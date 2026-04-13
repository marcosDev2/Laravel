<?php

namespace App\Services\Email\Throttle;

use Illuminate\Contracts\Cache\Lock;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;

/**
 * Serviço central de throttling do módulo de e-mail.
 *
 * Estratégia:
 * - token bucket em Redis
 * - buckets independentes para limite global, por campanha e por domínio
 * - locks por bucket para segurança com múltiplos workers concorrentes
 *
 * Contexto esperado:
 * - campaign_id?: int|string
 * - domain?: string
 * - cost?: int|float
 * - limits?: array{
 *      global_per_minute?: int|float,
 *      campaign_per_minute?: int|float,
 *      domain_per_minute?: int|float
 *   }
 */
class EmailThrottleService
{
    private const REDIS_PREFIX = 'email:throttle';

    private const LOCK_TTL_SECONDS = 5;

    private const STATE_TTL_SECONDS = 7200;

    /**
     * Tenta consumir 1 token do contexto informado.
     */
    public function acquireToken(array $context = []): bool
    {
        $cost = $this->resolveCost($context);
        $buckets = $this->resolveBuckets($context);

        if ($buckets === []) {
            return true;
        }

        $locks = $this->acquireLocks($buckets);

        try {
            $states = [];

            foreach ($buckets as $bucket) {
                $state = $this->loadBucketState($bucket);
                $state = $this->refillBucket($bucket, $state);

                if ($state['tokens'] + $this->epsilon() < $cost) {
                    return false;
                }

                $states[] = [
                    'bucket' => $bucket,
                    'state' => $state,
                ];
            }

            foreach ($states as $item) {
                $state = $item['state'];
                $state['tokens'] = max(0.0, $state['tokens'] - $cost);
                $state['updated_at'] = $this->now();

                $this->persistBucketState($item['bucket'], $state);
            }

            return true;
        } finally {
            $this->releaseLocks($locks);
        }
    }

    /**
     * Devolve tokens para o contexto informado.
     *
     * Útil para rollback operacional quando uma tentativa foi reservada,
     * mas o envio não deve mais ocorrer naquela janela.
     */
    public function releaseToken(array $context = []): void
    {
        $cost = $this->resolveCost($context);
        $buckets = $this->resolveBuckets($context);

        if ($buckets === []) {
            return;
        }

        $locks = $this->acquireLocks($buckets);

        try {
            foreach ($buckets as $bucket) {
                $state = $this->loadBucketState($bucket);
                $state = $this->refillBucket($bucket, $state);
                $state['tokens'] = min($bucket['capacity'], $state['tokens'] + $cost);
                $state['updated_at'] = $this->now();

                $this->persistBucketState($bucket, $state);
            }
        } finally {
            $this->releaseLocks($locks);
        }
    }

    /**
     * Calcula o delay sugerido até existir capacidade suficiente.
     */
    public function getRetryDelay(array $context = []): int
    {
        $cost = $this->resolveCost($context);
        $buckets = $this->resolveBuckets($context);

        if ($buckets === []) {
            return 0;
        }

        $locks = $this->acquireLocks($buckets);

        try {
            $delay = 0.0;

            foreach ($buckets as $bucket) {
                $state = $this->loadBucketState($bucket);
                $state = $this->refillBucket($bucket, $state);

                if ($state['tokens'] + $this->epsilon() >= $cost) {
                    continue;
                }

                $missing = max(0.0, $cost - $state['tokens']);
                $seconds = $missing / $bucket['refill_rate_per_second'];
                $delay = max($delay, $seconds);
            }

            if ($delay <= 0.0) {
                return 0;
            }

            return (int) ceil($delay) + random_int(1, 3);
        } finally {
            $this->releaseLocks($locks);
        }
    }

    /**
     * Indica se há capacidade disponível sem consumir definitivamente.
     */
    public function canSend(array $context = []): bool
    {
        return $this->getRetryDelay($context) === 0;
    }

    /**
     * Wrapper compatível com o skeleton anterior.
     */
    public function consume(array $context = []): void
    {
        $this->acquireToken($context);
    }

    /**
     * Wrapper compatível com o skeleton anterior.
     */
    public function nextAvailableDelay(array $context = []): int
    {
        return $this->getRetryDelay($context);
    }

    /**
     * Monta os buckets ativos para o contexto recebido.
     *
     * @return array<int, array<string, float|int|string>>
     */
    private function resolveBuckets(array $context): array
    {
        $limits = $this->resolveLimits($context);
        $buckets = [
            $this->makeBucket('global', 'global', (float) $limits['global_per_minute']),
        ];

        if (!empty($context['campaign_id'])) {
            $buckets[] = $this->makeBucket(
                'campaign',
                (string) $context['campaign_id'],
                (float) $limits['campaign_per_minute']
            );
        }

        if (!empty($context['domain'])) {
            $buckets[] = $this->makeBucket(
                'domain',
                mb_strtolower(trim((string) $context['domain'])),
                (float) $limits['domain_per_minute']
            );
        }

        return $buckets;
    }

    /**
     * Resolve limites padrão com possibilidade de override por contexto.
     *
     * @return array<string, int|float>
     */
    private function resolveLimits(array $context): array
    {
        $overrides = is_array($context['limits'] ?? null) ? $context['limits'] : [];

        return [
            'global_per_minute' => max(
                1,
                (float) ($overrides['global_per_minute'] ?? config('email.rate_limits.global_per_minute', 60))
            ),
            'campaign_per_minute' => max(
                1,
                (float) ($overrides['campaign_per_minute'] ?? config('email.rate_limits.campaign_per_minute', 60))
            ),
            'domain_per_minute' => max(
                1,
                (float) ($overrides['domain_per_minute'] ?? config('email.rate_limits.domain_per_minute', 30))
            ),
        ];
    }

    /**
     * Cria a definição de um token bucket.
     *
     * @return array<string, float|int|string>
     */
    private function makeBucket(string $scope, string $identifier, float $capacity): array
    {
        return [
            'scope' => $scope,
            'identifier' => $identifier,
            'key' => sprintf('%s:%s:%s', self::REDIS_PREFIX, $scope, $identifier),
            'capacity' => $capacity,
            'refill_rate_per_second' => $capacity / 60,
        ];
    }

    /**
     * Carrega estado atual do bucket ou inicializa cheio.
     *
     * @param  array<string, float|int|string>  $bucket
     * @return array<string, float>
     */
    private function loadBucketState(array $bucket): array
    {
        $raw = Redis::get((string) $bucket['key']);

        if (!is_string($raw) || trim($raw) === '') {
            return [
                'tokens' => (float) $bucket['capacity'],
                'updated_at' => $this->now(),
            ];
        }

        $decoded = json_decode($raw, true);

        if (!is_array($decoded)) {
            return [
                'tokens' => (float) $bucket['capacity'],
                'updated_at' => $this->now(),
            ];
        }

        return [
            'tokens' => min((float) $bucket['capacity'], max(0.0, (float) ($decoded['tokens'] ?? $bucket['capacity']))),
            'updated_at' => max(0.0, (float) ($decoded['updated_at'] ?? $this->now())),
        ];
    }

    /**
     * Reabastece tokens conforme o tempo decorrido.
     *
     * @param  array<string, float|int|string>  $bucket
     * @param  array<string, float>  $state
     * @return array<string, float>
     */
    private function refillBucket(array $bucket, array $state): array
    {
        $now = $this->now();
        $elapsed = max(0.0, $now - $state['updated_at']);

        if ($elapsed <= 0.0) {
            return $state;
        }

        $refilled = $state['tokens'] + ($elapsed * (float) $bucket['refill_rate_per_second']);

        return [
            'tokens' => min((float) $bucket['capacity'], $refilled),
            'updated_at' => $now,
        ];
    }

    /**
     * Persiste o estado atualizado do bucket.
     *
     * @param  array<string, float|int|string>  $bucket
     * @param  array<string, float>  $state
     */
    private function persistBucketState(array $bucket, array $state): void
    {
        Redis::setex(
            (string) $bucket['key'],
            self::STATE_TTL_SECONDS,
            json_encode([
                'tokens' => $state['tokens'],
                'updated_at' => $state['updated_at'],
            ], JSON_THROW_ON_ERROR)
        );
    }

    /**
     * Adquire locks dos buckets em ordem estável para evitar deadlock.
     *
     * @param  array<int, array<string, float|int|string>>  $buckets
     * @return array<int, Lock>
     */
    private function acquireLocks(array $buckets): array
    {
        usort($buckets, static fn (array $a, array $b) => strcmp((string) $a['key'], (string) $b['key']));

        $locks = [];

        foreach ($buckets as $bucket) {
            $lock = Cache::store('redis')->lock(
                sprintf('%s:lock', (string) $bucket['key']),
                self::LOCK_TTL_SECONDS
            );

            $secondsToWait = 2;
            $owner = $lock->block($secondsToWait);

            if ($owner === false) {
                $this->releaseLocks($locks);

                throw new \RuntimeException('Unable to acquire throttle lock.');
            }

            $locks[] = $lock;
        }

        return $locks;
    }

    /**
     * Libera os locks adquiridos.
     *
     * @param  array<int, Lock>  $locks
     */
    private function releaseLocks(array $locks): void
    {
        foreach (array_reverse($locks) as $lock) {
            $lock->release();
        }
    }

    /**
     * Resolve custo padrão do consumo.
     */
    private function resolveCost(array $context): float
    {
        return max(0.000001, (float) ($context['cost'] ?? 1));
    }

    /**
     * Timestamp de alta resolução para cálculo de refill.
     */
    private function now(): float
    {
        return microtime(true);
    }

    /**
     * Tolerância pequena para comparação de floats.
     */
    private function epsilon(): float
    {
        return 0.000001;
    }
}
