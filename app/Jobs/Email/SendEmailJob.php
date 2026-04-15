<?php

namespace App\Jobs\Email;

use DateTimeInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Mail\Message;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Unidade de envio do módulo de e-mail.
 *
 * Responsabilidades:
 * - processar 1 destinatário por job
 * - revalidar idempotência antes do envio
 * - aplicar supressão, concorrência e rate limit
 * - enviar via Mail do Laravel
 * - registrar tentativas, falhas e resultado final
 */
class SendEmailJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 5;

    public int $timeout = 120;

    /**
     * @param  array{
     *     campaign_id:int,
     *     campaign_uuid:string,
     *     campaign_recipient_id:int,
     *     correlation_id:string,
     *     sender:array{name?:string|null,email:string,reply_to_email?:string|null},
     *     subject:string,
     *     content:array{html?:string|null,text?:string|null},
     *     attachments?:array<int, array{filename:string,mime?:string|null,content_base64:string}>,
     *     recipient:array{id?:int|null,email:string,normalized_email:string,domain:string,name?:string|null,metadata?:array}
     * }  $payload
     */
    public function __construct(
        public readonly array $payload
    ) {
        $this->onQueue('mail-campaign-send');
    }

    /**
     * Backoff com jitter para retries temporários.
     *
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [
            30 + random_int(1, 10),
            90 + random_int(5, 20),
            180 + random_int(10, 30),
            300 + random_int(15, 45),
        ];
    }

    /**
     * Limite de tempo total de retry do job.
     */
    public function retryUntil(): DateTimeInterface
    {
        return now()->addHours(6);
    }

    /**
     * Executa a tentativa de envio de um único destinatário.
     */
    public function handle(): void
    {
        $campaignRecipient = $this->loadCampaignRecipient();

        if ($campaignRecipient === null) {
            Log::warning('email.send.job_missing_campaign_recipient', [
                'payload' => $this->payload,
            ]);

            return;
        }

        if ($this->alreadySent($campaignRecipient)) {
            Log::info('email.send.already_sent', [
                'campaign_id' => $campaignRecipient->campaign_id,
                'campaign_recipient_id' => $campaignRecipient->id,
                'recipient_email' => $campaignRecipient->email,
                'correlation_id' => $campaignRecipient->correlation_id,
            ]);

            return;
        }

        if ($this->isSuppressed($campaignRecipient)) {
            $this->markSuppressedAbort($campaignRecipient, 'suppressed_before_send');

            return;
        }

        $jobLock = $this->acquireJobLock((int) $campaignRecipient->id);

        if ($jobLock === null) {
            Log::info('email.send.job_locked', [
                'campaign_id' => $campaignRecipient->campaign_id,
                'campaign_recipient_id' => $campaignRecipient->id,
                'recipient_email' => $campaignRecipient->email,
                'correlation_id' => $campaignRecipient->correlation_id,
            ]);

            $this->release($this->shortDelay());

            return;
        }

        $concurrencyTokenAcquired = false;

        try {
            if ($this->alreadySent($campaignRecipient)) {
                return;
            }

            $concurrencyTokenAcquired = $this->acquireCampaignConcurrencyToken($campaignRecipient);

            if ($concurrencyTokenAcquired === false) {
                Log::info('email.send.concurrency_throttled', [
                    'campaign_id' => $campaignRecipient->campaign_id,
                    'campaign_recipient_id' => $campaignRecipient->id,
                    'recipient_email' => $campaignRecipient->email,
                    'correlation_id' => $campaignRecipient->correlation_id,
                ]);

                $this->release($this->shortDelay());

                return;
            }

            $rateDelay = $this->resolveRateLimitDelay($campaignRecipient);

            if ($rateDelay !== null) {
                Log::info('email.send.rate_limited', [
                    'campaign_id' => $campaignRecipient->campaign_id,
                    'campaign_recipient_id' => $campaignRecipient->id,
                    'recipient_email' => $campaignRecipient->email,
                    'domain' => $campaignRecipient->domain,
                    'delay' => $rateDelay,
                    'correlation_id' => $campaignRecipient->correlation_id,
                ]);

                $this->release($rateDelay);

                return;
            }

            $this->markAttemptStarted($campaignRecipient);

            $messageId = $this->makeMessageId($campaignRecipient);

            $this->sendMessage($campaignRecipient, $messageId);

            $this->markSent($campaignRecipient, $messageId);

            Log::info('email.send.sent', [
                'campaign_id' => $campaignRecipient->campaign_id,
                'campaign_recipient_id' => $campaignRecipient->id,
                'recipient_email' => $campaignRecipient->email,
                'domain' => $campaignRecipient->domain,
                'message_id' => $messageId,
                'attempt' => $this->attempts(),
                'correlation_id' => $campaignRecipient->correlation_id,
            ]);
        } catch (Throwable $throwable) {
            $classification = $this->classifyThrowable($throwable);

            $this->recordFailure($campaignRecipient, $classification, $throwable);

            Log::error('email.send.failed', [
                'campaign_id' => $campaignRecipient->campaign_id,
                'campaign_recipient_id' => $campaignRecipient->id,
                'recipient_email' => $campaignRecipient->email,
                'domain' => $campaignRecipient->domain,
                'attempt' => $this->attempts(),
                'classification' => $classification['classification'],
                'smtp_code' => $classification['smtp_code'],
                'error' => $throwable->getMessage(),
                'correlation_id' => $campaignRecipient->correlation_id,
            ]);

            if ($classification['should_retry'] === true && $this->attempts() < $this->tries) {
                throw $throwable;
            }
        } finally {
            if ($concurrencyTokenAcquired === true) {
                $this->releaseCampaignConcurrencyToken($campaignRecipient);
            }

            $jobLock->release();
        }
    }

    /**
     * Callback do Laravel quando o job esgota tentativas ou falha definitivamente.
     */
    public function failed(Throwable $throwable): void
    {
        $campaignRecipient = $this->loadCampaignRecipient();

        if ($campaignRecipient === null || $this->alreadySent($campaignRecipient)) {
            return;
        }

        $classification = $this->classifyThrowable($throwable);

        DB::table('email.campaign_recipients')
            ->where('id', $campaignRecipient->id)
            ->update([
                'status' => 'failed',
                'attempt_count' => max((int) $campaignRecipient->attempt_count, $this->attempts()),
                'last_attempt_at' => now(),
                'failed_at' => now(),
                'smtp_code' => $classification['smtp_code'],
                'error_code' => $classification['error_code'],
                'error_message' => mb_substr($throwable->getMessage(), 0, 65535),
                'updated_at' => now(),
            ]);

        $this->upsertDelivery([
            'campaign_id' => (int) $campaignRecipient->campaign_id,
            'recipient_id' => $campaignRecipient->recipient_id !== null ? (int) $campaignRecipient->recipient_id : null,
            'campaign_recipient_id' => (int) $campaignRecipient->id,
            'correlation_id' => (string) $campaignRecipient->correlation_id,
            'domain' => (string) $campaignRecipient->domain,
            'status' => 'failed',
            'smtp_response' => mb_substr($throwable->getMessage(), 0, 65535),
            'message_id' => $campaignRecipient->message_id,
            'attempt_number' => $this->attempts(),
            'error_type' => $classification['classification'],
            'error_message' => mb_substr($throwable->getMessage(), 0, 65535),
            'occurred_at' => now(),
        ]);
    }

    /**
     * Carrega o destinatário da campanha com os dados necessários para o envio.
     */
    private function loadCampaignRecipient(): ?object
    {
        return DB::table('email.campaign_recipients as cr')
            ->join('email.campaigns as c', 'c.id', '=', 'cr.campaign_id')
            ->leftJoin('email.recipients as r', 'r.id', '=', 'cr.recipient_id')
            ->select([
                'cr.id',
                'cr.campaign_id',
                'cr.recipient_id',
                'cr.correlation_id',
                'cr.email',
                'cr.normalized_email',
                'cr.domain',
                'cr.name',
                'cr.status',
                'cr.suppression_reason',
                'cr.attempt_count',
                'cr.message_id',
                'c.uuid as campaign_uuid',
                'c.status as campaign_status',
                'c.max_concurrency',
                'c.from_name',
                'c.from_email',
                'c.reply_to_email',
                'c.subject',
                'c.html_body_snapshot',
                'c.text_body_snapshot',
                'r.is_unsubscribed',
            ])
            ->where('cr.id', $this->payload['campaign_recipient_id'])
            ->first();
    }

    /**
     * Impede processamento concorrente do mesmo recipient/job.
     */
    private function acquireJobLock(int $campaignRecipientId): ?Lock
    {
        $lock = $this->cacheStore()->lock("email:job:send:{$campaignRecipientId}", $this->timeout + 30);

        return $lock->get() ? $lock : null;
    }

    /**
     * Verifica se o registro já foi enviado anteriormente.
     */
    private function alreadySent(object $campaignRecipient): bool
    {
        $status = DB::table('email.campaign_recipients')
            ->where('id', $campaignRecipient->id)
            ->value('status');

        return $status === 'sent';
    }

    /**
     * Revalida supressão antes do envio para cobrir mudanças após o enqueue.
     */
    private function isSuppressed(object $campaignRecipient): bool
    {
        if ((bool) ($campaignRecipient->is_unsubscribed ?? false) === true) {
            return true;
        }

        return DB::table('email.suppressions')
            ->where('normalized_email', $campaignRecipient->normalized_email)
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->exists();
    }

    /**
     * Marca o abort por supressão sem tentar envio.
     */
    private function markSuppressedAbort(object $campaignRecipient, string $reason): void
    {
        DB::table('email.campaign_recipients')
            ->where('id', $campaignRecipient->id)
            ->update([
                'status' => 'failed',
                'suppression_reason' => $reason,
                'last_attempt_at' => now(),
                'failed_at' => now(),
                'error_code' => 'suppressed',
                'error_message' => 'Recipient suppressed before send.',
                'updated_at' => now(),
            ]);

        $this->upsertDelivery([
            'campaign_id' => (int) $campaignRecipient->campaign_id,
            'recipient_id' => $campaignRecipient->recipient_id !== null ? (int) $campaignRecipient->recipient_id : null,
            'campaign_recipient_id' => (int) $campaignRecipient->id,
            'correlation_id' => (string) $campaignRecipient->correlation_id,
            'domain' => (string) $campaignRecipient->domain,
            'status' => 'failed',
            'smtp_response' => null,
            'message_id' => $campaignRecipient->message_id,
            'attempt_number' => max(1, $this->attempts()),
            'error_type' => 'suppressed',
            'error_message' => 'Recipient suppressed before send.',
            'occurred_at' => now(),
        ]);

        Log::info('email.send.suppressed_abort', [
            'campaign_id' => $campaignRecipient->campaign_id,
            'campaign_recipient_id' => $campaignRecipient->id,
            'recipient_email' => $campaignRecipient->email,
            'domain' => $campaignRecipient->domain,
            'correlation_id' => $campaignRecipient->correlation_id,
        ]);
    }

    /**
     * Tenta adquirir um token de concorrência por campanha.
     */
    private function acquireCampaignConcurrencyToken(object $campaignRecipient): bool
    {
        $limit = (int) ($campaignRecipient->max_concurrency ?: config('email.max_campaign_concurrency', 3));

        if ($limit < 1) {
            $limit = 1;
        }

        $counterKey = "email:campaign:concurrency:{$campaignRecipient->campaign_id}";
        $lock = $this->cacheStore()->lock("{$counterKey}:lock", 5);

        if ($lock->get() === false) {
            return false;
        }

        try {
            $current = $this->counterValue($counterKey);

            if ($current >= $limit) {
                return false;
            }

            $updated = $this->incrementCounter($counterKey, $this->timeout + 60);

            return $updated >= 1;
        } finally {
            $lock->release();
        }
    }

    /**
     * Libera o token de concorrência da campanha.
     */
    private function releaseCampaignConcurrencyToken(object $campaignRecipient): void
    {
        $counterKey = "email:campaign:concurrency:{$campaignRecipient->campaign_id}";
        $lock = $this->cacheStore()->lock("{$counterKey}:lock", 5);

        if ($lock->get() === false) {
            return;
        }

        try {
            $current = $this->counterValue($counterKey);

            if ($current <= 1) {
                $this->forgetCounter($counterKey);

                return;
            }

            $this->decrementCounter($counterKey, $this->timeout + 60);
        } finally {
            $lock->release();
        }
    }

    /**
     * Aplica rate limit global, por campanha e por domínio.
     */
    private function resolveRateLimitDelay(object $campaignRecipient): ?int
    {
        $windows = [
            [
                'key' => 'email:rate:global',
                'limit' => max(1, (int) config('email.rate_limits.global_per_minute', 60)),
            ],
            [
                'key' => "email:rate:campaign:{$campaignRecipient->campaign_id}",
                'limit' => max(1, (int) config('email.rate_limits.campaign_per_minute', 60)),
            ],
            [
                'key' => "email:rate:domain:{$campaignRecipient->domain}",
                'limit' => max(1, (int) config('email.rate_limits.domain_per_minute', 30)),
            ],
        ];

        foreach ($windows as $window) {
            $delay = $this->acquireRateLimitWindow($window['key'], $window['limit']);

            if ($delay !== null) {
                return $delay;
            }
        }

        return null;
    }

    /**
     * Consome slot da janela atual; se exceder, retorna delay para próxima tentativa.
     */
    private function acquireRateLimitWindow(string $baseKey, int $limit): ?int
    {
        $window = now()->format('YmdHi');
        $key = "{$baseKey}:{$window}";
        $lock = $this->cacheStore()->lock("{$key}:lock", 5);

        if ($lock->get() === false) {
            return $this->shortDelay();
        }

        try {
            $current = $this->incrementCounter($key, 70);
        } finally {
            $lock->release();
        }

        if ($current <= $limit) {
            return null;
        }

        return $this->secondsUntilNextMinute() + random_int(2, 10);
    }

    /**
     * Atualiza metadados da tentativa atual.
     */
    private function markAttemptStarted(object $campaignRecipient): void
    {
        DB::table('email.campaign_recipients')
            ->where('id', $campaignRecipient->id)
            ->update([
                'attempt_count' => max((int) $campaignRecipient->attempt_count, $this->attempts()),
                'last_attempt_at' => now(),
                'updated_at' => now(),
            ]);
    }

    /**
     * Envia o e-mail usando o mailer padrão do Laravel.
     */
    private function sendMessage(object $campaignRecipient, string $messageId): void
    {
        $html = $this->payload['content']['html'] ?? $campaignRecipient->html_body_snapshot;
        $text = $this->payload['content']['text'] ?? $campaignRecipient->text_body_snapshot;
        $subject = (string) ($this->payload['subject'] ?? $campaignRecipient->subject);
        $sender = $this->payload['sender'] ?? [
            'name' => $campaignRecipient->from_name,
            'email' => $campaignRecipient->from_email,
            'reply_to_email' => $campaignRecipient->reply_to_email,
        ];

        if (($html === null || trim((string) $html) === '') && ($text === null || trim((string) $text) === '')) {
            throw new \RuntimeException('Email content is empty.');
        }

        Mail::mailer(config('mail.default'))->send([], [], function (Message $message) use (
            $campaignRecipient,
            $sender,
            $subject,
            $html,
            $text,
            $messageId
        ): void {
            $message->from((string) $sender['email'], $sender['name'] ?? null);
            $message->to((string) $campaignRecipient->email, $campaignRecipient->name ?: null);
            $message->subject($subject);

            if (!empty($sender['reply_to_email'])) {
                $message->replyTo((string) $sender['reply_to_email']);
            }

            $symfonyMessage = $message->getSymfonyMessage();
            $symfonyMessage->getHeaders()->addTextHeader('X-Correlation-ID', (string) $this->payload['correlation_id']);
            $symfonyMessage->getHeaders()->addTextHeader('X-Campaign-ID', (string) $this->payload['campaign_id']);
            $symfonyMessage->getHeaders()->addTextHeader('X-Campaign-Recipient-ID', (string) $campaignRecipient->id);
            $symfonyMessage->getHeaders()->addTextHeader('X-Internal-Message-ID', $messageId);

            if ($html !== null && trim((string) $html) !== '') {
                $symfonyMessage->html((string) $html);
            }

            if ($text !== null && trim((string) $text) !== '') {
                $symfonyMessage->text((string) $text);
            }

            foreach (($this->payload['attachments'] ?? []) as $attachment) {
                $content = base64_decode((string) ($attachment['content_base64'] ?? ''), true);

                if ($content === false) {
                    continue;
                }

                $message->attachData(
                    $content,
                    (string) ($attachment['filename'] ?? 'anexo.bin'),
                    array_filter([
                        'mime' => $attachment['mime'] ?? null,
                    ])
                );
            }
        });
    }

    /**
     * Marca o envio como concluído.
     */
    private function markSent(object $campaignRecipient, string $messageId): void
    {
        DB::table('email.campaign_recipients')
            ->where('id', $campaignRecipient->id)
            ->update([
                'status' => 'sent',
                'attempt_count' => max((int) $campaignRecipient->attempt_count, $this->attempts()),
                'last_attempt_at' => now(),
                'sent_at' => now(),
                'message_id' => $messageId,
                'error_code' => null,
                'error_message' => null,
                'smtp_code' => null,
                'updated_at' => now(),
            ]);

        $this->upsertDelivery([
            'campaign_id' => (int) $campaignRecipient->campaign_id,
            'recipient_id' => $campaignRecipient->recipient_id !== null ? (int) $campaignRecipient->recipient_id : null,
            'campaign_recipient_id' => (int) $campaignRecipient->id,
            'correlation_id' => (string) $campaignRecipient->correlation_id,
            'domain' => (string) $campaignRecipient->domain,
            'status' => 'sent',
            'smtp_response' => 'accepted',
            'message_id' => $messageId,
            'attempt_number' => $this->attempts(),
            'error_type' => null,
            'error_message' => null,
            'occurred_at' => now(),
        ]);
    }

    /**
     * Trata falhas temporárias e permanentes.
     */
    private function recordFailure(object $campaignRecipient, array $classification, Throwable $throwable): void
    {
        $status = $classification['is_permanent'] === true ? 'bounced' : 'failed';

        DB::table('email.campaign_recipients')
            ->where('id', $campaignRecipient->id)
            ->update([
                'status' => $status,
                'attempt_count' => max((int) $campaignRecipient->attempt_count, $this->attempts()),
                'last_attempt_at' => now(),
                'failed_at' => now(),
                'bounced_at' => $status === 'bounced' ? now() : null,
                'smtp_code' => $classification['smtp_code'],
                'error_code' => $classification['error_code'],
                'error_message' => mb_substr($throwable->getMessage(), 0, 65535),
                'updated_at' => now(),
            ]);

        $this->upsertDelivery([
            'campaign_id' => (int) $campaignRecipient->campaign_id,
            'recipient_id' => $campaignRecipient->recipient_id !== null ? (int) $campaignRecipient->recipient_id : null,
            'campaign_recipient_id' => (int) $campaignRecipient->id,
            'correlation_id' => (string) $campaignRecipient->correlation_id,
            'domain' => (string) $campaignRecipient->domain,
            'status' => $status,
            'smtp_response' => mb_substr($throwable->getMessage(), 0, 65535),
            'message_id' => $campaignRecipient->message_id,
            'attempt_number' => $this->attempts(),
            'error_type' => $classification['classification'],
            'error_message' => mb_substr($throwable->getMessage(), 0, 65535),
            'occurred_at' => now(),
        ]);

        if ($classification['is_permanent'] === true) {
            $this->persistSuppression($campaignRecipient, $classification, $throwable);
        }
    }

    /**
     * Registra entrega ou atualiza tentativa existente.
     *
     * @param  array<string, mixed>  $delivery
     */
    private function upsertDelivery(array $delivery): void
    {
        DB::table('email.deliveries')->updateOrInsert(
            [
                'campaign_recipient_id' => $delivery['campaign_recipient_id'],
                'attempt_number' => $delivery['attempt_number'],
            ],
            [
                'uuid' => (string) Str::uuid(),
                'campaign_id' => $delivery['campaign_id'],
                'recipient_id' => $delivery['recipient_id'],
                'correlation_id' => $delivery['correlation_id'],
                'provider' => config('mail.default'),
                'transport' => config('mail.mailers.' . config('mail.default') . '.transport'),
                'domain' => $delivery['domain'],
                'status' => $delivery['status'],
                'smtp_response' => $delivery['smtp_response'],
                'message_id' => $delivery['message_id'],
                'error_type' => $delivery['error_type'],
                'error_message' => $delivery['error_message'],
                'occurred_at' => $delivery['occurred_at'],
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    /**
     * Persiste supressão para falhas permanentes.
     */
    private function persistSuppression(object $campaignRecipient, array $classification, Throwable $throwable): void
    {
        DB::table('email.suppressions')->updateOrInsert(
            [
                'normalized_email' => $campaignRecipient->normalized_email,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'correlation_id' => $campaignRecipient->correlation_id,
                'campaign_id' => $campaignRecipient->campaign_id,
                'recipient_id' => $campaignRecipient->recipient_id,
                'email' => $campaignRecipient->email,
                'domain' => $campaignRecipient->domain,
                'reason' => $classification['suppression_reason'],
                'source' => 'send_email_job',
                'contact_origin' => null,
                'notes' => mb_substr($throwable->getMessage(), 0, 65535),
                'expires_at' => null,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }

    /**
     * Classifica erro de envio entre temporário e permanente.
     *
     * @return array{
     *     classification:string,
     *     error_code:string,
     *     smtp_code:?string,
     *     is_permanent:bool,
     *     should_retry:bool,
     *     suppression_reason:string
     * }
     */
    private function classifyThrowable(Throwable $throwable): array
    {
        $message = mb_strtolower($throwable->getMessage());
        $smtpCode = $this->extractSmtpCode($throwable->getMessage());

        if (
            str_contains($message, 'timed out')
            || str_contains($message, 'timeout')
            || str_contains($message, 'connection reset')
            || str_contains($message, 'connection refused')
            || str_contains($message, 'could not connect')
            || ($smtpCode !== null && str_starts_with($smtpCode, '4'))
        ) {
            return [
                'classification' => 'temporary',
                'error_code' => 'temporary_delivery_failure',
                'smtp_code' => $smtpCode,
                'is_permanent' => false,
                'should_retry' => true,
                'suppression_reason' => 'temporary_delivery_failure',
            ];
        }

        if (
            str_contains($message, 'user unknown')
            || str_contains($message, 'mailbox unavailable')
            || str_contains($message, 'invalid recipient')
            || str_contains($message, 'recipient address rejected')
            || str_contains($message, 'no such user')
            || str_contains($message, 'domain not found')
            || ($smtpCode !== null && str_starts_with($smtpCode, '5'))
        ) {
            return [
                'classification' => 'permanent',
                'error_code' => 'permanent_delivery_failure',
                'smtp_code' => $smtpCode,
                'is_permanent' => true,
                'should_retry' => false,
                'suppression_reason' => 'hard_bounce',
            ];
        }

        return [
            'classification' => 'unknown',
            'error_code' => 'unknown_delivery_failure',
            'smtp_code' => $smtpCode,
            'is_permanent' => false,
            'should_retry' => true,
            'suppression_reason' => 'unknown_delivery_failure',
        ];
    }

    /**
     * Extrai o primeiro código SMTP encontrado na mensagem.
     */
    private function extractSmtpCode(string $message): ?string
    {
        if (preg_match('/\b([245]\d{2})\b/', $message, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Gera identificador interno do envio.
     */
    private function makeMessageId(object $campaignRecipient): string
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST);
        $host = is_string($host) && $host !== '' ? $host : 'localhost';

        return sprintf(
            '<campaign-%s-recipient-%s-%s@%s>',
            $campaignRecipient->campaign_id,
            $campaignRecipient->id,
            Str::uuid(),
            $host
        );
    }

    /**
     * Delay curto com jitter para contenção de concorrência.
     */
    private function shortDelay(): int
    {
        return random_int(5, 15);
    }

    /**
     * Quantos segundos faltam para a próxima janela de minuto.
     */
    private function secondsUntilNextMinute(): int
    {
        return 60 - (int) now()->format('s');
    }

    private function cacheStore()
    {
        return Cache::store(config('cache.default'));
    }

    private function counterValue(string $key): int
    {
        return (int) ($this->cacheStore()->get($key, 0) ?? 0);
    }

    private function incrementCounter(string $key, int $ttlSeconds): int
    {
        $store = $this->cacheStore();

        $store->add($key, 0, $ttlSeconds);

        $updated = $store->increment($key);

        return is_numeric($updated) ? (int) $updated : $this->counterValue($key);
    }

    private function decrementCounter(string $key, int $ttlSeconds): int
    {
        $store = $this->cacheStore();
        $current = $this->counterValue($key);

        if ($current <= 1) {
            $store->forget($key);

            return 0;
        }

        $updated = $store->decrement($key);

        if (! is_numeric($updated)) {
            $store->put($key, $current - 1, $ttlSeconds);

            return $current - 1;
        }

        return max(0, (int) $updated);
    }

    private function forgetCounter(string $key): void
    {
        $this->cacheStore()->forget($key);
    }
}
