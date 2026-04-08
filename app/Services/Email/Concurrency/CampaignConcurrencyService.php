<?php

namespace App\Services\Email\Concurrency;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;

/**
 * Controla concorrência por campanha para evitar burst de envios.
 *
 * Estratégia:
 * - contador por campanha em Redis
 * - lock por campanha para serializar acquire/release
 * - TTL no contador para recuperação em caso de falha de worker
 */
class CampaignConcurrencyService
{
    private const REDIS_PREFIX = 'email:campaign:concurrency';

    private const LOCK_TTL_SECONDS = 5;

    private const COUNTER_TTL_SECONDS = 900;

    /**
     * Tenta adquirir um slot de concorrência para a campanha.
     */
    public function acquire(string $campaignKey, ?int $maxConcurrency = null): bool
    {
        $limit = $this->limit($campaignKey, $maxConcurrency);
        $counterKey = $this->counterKey($campaignKey);
        $lock = Cache::store('redis')->lock($this->lockKey($campaignKey), self::LOCK_TTL_SECONDS);

        return $lock->block(2, function () use ($counterKey, $limit): bool {
            $current = (int) (Redis::get($counterKey) ?? 0);

            if ($current >= $limit) {
                return false;
            }

            $updated = (int) Redis::incr($counterKey);

            if ($updated === 1) {
                Redis::expire($counterKey, self::COUNTER_TTL_SECONDS);
            } else {
                Redis::expire($counterKey, self::COUNTER_TTL_SECONDS);
            }

            return true;
        });
    }

    /**
     * Libera um slot previamente adquirido.
     */
    public function release(string $campaignKey): void
    {
        $counterKey = $this->counterKey($campaignKey);
        $lock = Cache::store('redis')->lock($this->lockKey($campaignKey), self::LOCK_TTL_SECONDS);

        $lock->block(2, function () use ($counterKey): void {
            $current = (int) (Redis::get($counterKey) ?? 0);

            if ($current <= 1) {
                Redis::del($counterKey);

                return;
            }

            Redis::decr($counterKey);
            Redis::expire($counterKey, self::COUNTER_TTL_SECONDS);
        });
    }

    /**
     * Retorna o limite configurado de concorrência da campanha.
     */
    public function limit(string $campaignKey, ?int $maxConcurrency = null): int
    {
        if ($maxConcurrency !== null && $maxConcurrency > 0) {
            return $maxConcurrency;
        }

        return max(1, (int) config('email.max_campaign_concurrency', 3));
    }

    /**
     * Retorna a concorrência atual observada para a campanha.
     */
    public function current(string $campaignKey): int
    {
        return (int) (Redis::get($this->counterKey($campaignKey)) ?? 0);
    }

    /**
     * Monta a chave Redis do contador da campanha.
     */
    private function counterKey(string $campaignKey): string
    {
        return sprintf('%s:%s', self::REDIS_PREFIX, trim($campaignKey));
    }

    /**
     * Monta a chave Redis de lock da campanha.
     */
    private function lockKey(string $campaignKey): string
    {
        return sprintf('%s:%s:lock', self::REDIS_PREFIX, trim($campaignKey));
    }
}
