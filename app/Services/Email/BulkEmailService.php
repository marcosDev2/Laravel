<?php

namespace App\Services\Email;

use App\Jobs\Email\SendEmailJob;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Serviço reutilizável para preparar e enfileirar envios em massa.
 *
 * Responsabilidades:
 * - validar payload
 * - normalizar e validar destinatários
 * - aplicar regras de supressão
 * - persistir campanha e destinatários
 * - garantir idempotência por correlation_id e por campaign + normalized_email
 * - enfileirar 1 job por e-mail elegível
 */
class BulkEmailService
{
    /**
     * Processa um payload de envio em massa e enfileira os e-mails elegíveis.
     *
     * Payload esperado:
     * - sender: array{name?: string|null, email: string, reply_to_email?: string|null}
     * - subject: string
     * - content: string|array{html?: string|null, text?: string|null}
     * - recipients: array<int, string|array{email: string, name?: string|null, source?: string|null, contact_origin?: string|null, metadata?: array}>
     * - correlation_id?: string
     * - name?: string
     * - type?: string
     * - queue?: string
     * - respect_unsubscribe?: bool
     * - template_id?: int|null
     * - created_by?: string|null
     * - attachments?: array<int, array{filename:string, mime?:string|null, content_base64:string}>
     *
     * @return array{
     *     campaign_id: int,
     *     campaign_uuid: string,
     *     correlation_id: string,
     *     queued: int,
     *     suppressed: int,
     *     total_recipients: int
     * }
     */
    public function dispatch(array $payload): array
    {
        $prepared = $this->preparePayload($payload);
        $jobsToDispatch = [];
        $summary = [
            'campaign_id' => 0,
            'campaign_uuid' => '',
            'correlation_id' => $prepared['correlation_id'],
            'queued' => 0,
            'suppressed' => 0,
            'total_recipients' => count($prepared['recipients']),
        ];

        DB::transaction(function () use ($prepared, &$jobsToDispatch, &$summary): void {
            $campaign = $this->firstOrCreateCampaign($prepared);

            $summary['campaign_id'] = (int) $campaign->id;
            $summary['campaign_uuid'] = (string) $campaign->uuid;

            foreach ($prepared['recipients'] as $recipient) {
                $recipientId = $this->firstOrCreateRecipient($recipient);

                if ($recipient['suppressed'] === true) {
                    $this->upsertSuppressedCampaignRecipient(
                        campaignId: (int) $campaign->id,
                        recipientId: $recipientId,
                        correlationId: $prepared['correlation_id'],
                        recipient: $recipient
                    );

                    $summary['suppressed']++;
                    continue;
                }

                $existing = DB::table('email.campaign_recipients')
                    ->where('campaign_id', $campaign->id)
                    ->where('normalized_email', $recipient['normalized_email'])
                    ->lockForUpdate()
                    ->first();

                // Idempotência: se o destinatário já foi associado à mesma campanha,
                // não geramos um novo job.
                if ($existing !== null) {
                    continue;
                }

                $campaignRecipientId = DB::table('email.campaign_recipients')->insertGetId([
                    'uuid' => (string) Str::uuid(),
                    'campaign_id' => $campaign->id,
                    'recipient_id' => $recipientId,
                    'correlation_id' => $prepared['correlation_id'],
                    'email' => $recipient['email'],
                    'normalized_email' => $recipient['normalized_email'],
                    'domain' => $recipient['domain'],
                    'name' => $recipient['name'],
                    'status' => 'queued',
                    'attempt_count' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $jobsToDispatch[] = [
                    'campaign_id' => (int) $campaign->id,
                    'campaign_uuid' => (string) $campaign->uuid,
                    'campaign_recipient_id' => (int) $campaignRecipientId,
                    'correlation_id' => $prepared['correlation_id'],
                    'sender' => $prepared['sender'],
                    'subject' => $prepared['subject'],
                    'content' => $prepared['content'],
                    'attachments' => $prepared['attachments'],
                    'recipient' => [
                        'id' => $recipientId,
                        'email' => $recipient['email'],
                        'normalized_email' => $recipient['normalized_email'],
                        'domain' => $recipient['domain'],
                        'name' => $recipient['name'],
                        'metadata' => $recipient['metadata'],
                    ],
                ];

                $summary['queued']++;
            }
        });

        $this->enqueue($jobsToDispatch, $prepared['queue']);

        return $summary;
    }

    /**
     * Valida a estrutura base do payload.
     */
    public function validatePayload(array $payload): void
    {
        if (!is_array($payload['sender'] ?? null)) {
            throw ValidationException::withMessages([
                'sender' => 'O remetente é obrigatório.',
            ]);
        }

        if (trim((string) ($payload['subject'] ?? '')) === '') {
            throw ValidationException::withMessages([
                'subject' => 'O assunto é obrigatório.',
            ]);
        }

        if (!array_key_exists('content', $payload)) {
            throw ValidationException::withMessages([
                'content' => 'O conteúdo é obrigatório.',
            ]);
        }

        if (!is_array($payload['recipients'] ?? null) || $payload['recipients'] === []) {
            throw ValidationException::withMessages([
                'recipients' => 'Informe ao menos um destinatário.',
            ]);
        }
    }

    /**
     * Normaliza remetente, conteúdo e destinatários.
     */
    public function preparePayload(array $payload): array
    {
        $this->validatePayload($payload);

        $sender = $this->normalizeSender($payload['sender']);
        $content = $this->normalizeContent($payload['content']);
        $recipients = $this->prepareRecipients($payload['recipients']);
        $attachments = $this->normalizeAttachments($payload['attachments'] ?? []);

        if ($recipients === []) {
            throw ValidationException::withMessages([
                'recipients' => 'Nenhum destinatário válido foi informado.',
            ]);
        }

        $correlationId = is_string($payload['correlation_id'] ?? null) && trim((string) $payload['correlation_id']) !== ''
            ? trim((string) $payload['correlation_id'])
            : $this->makeDeterministicUuid(
                json_encode([
                    'sender' => $sender,
                    'subject' => trim((string) $payload['subject']),
                    'content' => $content,
                    'recipients' => array_column($recipients, 'normalized_email'),
                ], JSON_THROW_ON_ERROR)
            );

        $respectUnsubscribe = array_key_exists('respect_unsubscribe', $payload)
            ? filter_var($payload['respect_unsubscribe'], FILTER_VALIDATE_BOOL)
            : true;

        $recipients = $this->filterEligibleRecipients($recipients, $respectUnsubscribe);

        return [
            'correlation_id' => $correlationId,
            'name' => isset($payload['name']) ? trim((string) $payload['name']) : 'Bulk Email Dispatch',
            'type' => isset($payload['type']) && trim((string) $payload['type']) !== ''
                ? trim((string) $payload['type'])
                : 'bulk',
            'queue' => isset($payload['queue']) && trim((string) $payload['queue']) !== ''
                ? trim((string) $payload['queue'])
                : (string) config('queue.email_queues.campaign_send', 'mail-campaign-send'),
            'respect_unsubscribe' => $respectUnsubscribe,
            'sender' => $sender,
            'subject' => trim((string) $payload['subject']),
            'content' => $content,
            'template_id' => isset($payload['template_id']) && $payload['template_id'] !== ''
                ? (int) $payload['template_id']
                : null,
            'created_by' => isset($payload['created_by']) ? (string) $payload['created_by'] : null,
            'attachments' => $attachments,
            'recipients' => $recipients,
        ];
    }

    /**
     * @param  mixed  $attachments
     * @return array<int, array{filename:string,mime:?string,content_base64:string}>
     */
    private function normalizeAttachments(mixed $attachments): array
    {
        if ($attachments === null || $attachments === []) {
            return [];
        }

        if (!is_array($attachments)) {
            throw ValidationException::withMessages([
                'attachments' => 'Os anexos devem ser informados em uma lista.',
            ]);
        }

        $normalized = [];

        foreach ($attachments as $index => $attachment) {
            if (!is_array($attachment)) {
                throw ValidationException::withMessages([
                    "attachments.{$index}" => 'Anexo inválido.',
                ]);
            }

            $filename = trim((string) ($attachment['filename'] ?? ''));
            $contentBase64 = trim((string) ($attachment['content_base64'] ?? ''));
            $mime = isset($attachment['mime']) ? trim((string) $attachment['mime']) : null;

            if ($filename === '') {
                throw ValidationException::withMessages([
                    "attachments.{$index}.filename" => 'O nome do anexo é obrigatório.',
                ]);
            }

            if ($contentBase64 === '' || base64_decode($contentBase64, true) === false) {
                throw ValidationException::withMessages([
                    "attachments.{$index}.content_base64" => 'O conteúdo do anexo deve estar em base64 válido.',
                ]);
            }

            $normalized[] = [
                'filename' => $filename,
                'mime' => $mime !== '' ? $mime : null,
                'content_base64' => $contentBase64,
            ];
        }

        return $normalized;
    }

    /**
     * Normaliza e deduplica destinatários por e-mail normalizado.
     *
     * @param  array<int, string|array<string, mixed>>  $recipients
     * @return array<int, array<string, mixed>>
     */
    public function prepareRecipients(array $recipients): array
    {
        $normalized = [];

        foreach ($recipients as $index => $recipient) {
            if (is_string($recipient)) {
                $email = $this->normalizeEmail($recipient, "recipients.{$index}");
                $normalizedEmail = mb_strtolower($email);

                $normalized[$normalizedEmail] = [
                    'email' => $email,
                    'normalized_email' => $normalizedEmail,
                    'domain' => $this->extractDomain($normalizedEmail),
                    'name' => null,
                    'source' => null,
                    'contact_origin' => null,
                    'metadata' => [],
                ];

                continue;
            }

            if (!is_array($recipient)) {
                throw ValidationException::withMessages([
                    "recipients.{$index}" => 'Destinatário inválido.',
                ]);
            }

            $email = $this->normalizeEmail($recipient['email'] ?? null, "recipients.{$index}.email");
            $normalizedEmail = mb_strtolower($email);

            $normalized[$normalizedEmail] = [
                'email' => $email,
                'normalized_email' => $normalizedEmail,
                'domain' => $this->extractDomain($normalizedEmail),
                'name' => isset($recipient['name']) ? trim((string) $recipient['name']) : null,
                'source' => isset($recipient['source']) ? trim((string) $recipient['source']) : null,
                'contact_origin' => isset($recipient['contact_origin']) ? trim((string) $recipient['contact_origin']) : null,
                'metadata' => isset($recipient['metadata']) && is_array($recipient['metadata'])
                    ? $recipient['metadata']
                    : [],
            ];
        }

        return array_values($normalized);
    }

    /**
     * Aplica regras de supressão e unsubscribe.
     *
     * @param  array<int, array<string, mixed>>  $recipients
     * @return array<int, array<string, mixed>>
     */
    public function filterEligibleRecipients(array $recipients, bool $respectUnsubscribe = true): array
    {
        $emails = array_column($recipients, 'normalized_email');
        $suppressed = $this->loadSuppressedEmails($emails);
        $unsubscribed = $respectUnsubscribe ? $this->loadUnsubscribedEmails($emails) : [];

        foreach ($recipients as &$recipient) {
            $recipient['suppressed'] = false;
            $recipient['suppression_reason'] = null;

            if (isset($suppressed[$recipient['normalized_email']])) {
                $recipient['suppressed'] = true;
                $recipient['suppression_reason'] = $suppressed[$recipient['normalized_email']];
                continue;
            }

            if (isset($unsubscribed[$recipient['normalized_email']])) {
                $recipient['suppressed'] = true;
                $recipient['suppression_reason'] = 'unsubscribed';
            }
        }
        unset($recipient);

        return $recipients;
    }

    /**
     * Enfileira 1 job por destinatário elegível.
     *
     * @param  array<int, array<string, mixed>>  $jobs
     */
    public function enqueue(array $jobs, string $queue): void
    {
        foreach ($jobs as $payload) {
            SendEmailJob::dispatch($payload)->onQueue($queue);
        }
    }

    /**
     * Cria ou reaproveita a campanha a partir do correlation_id.
     */
    private function firstOrCreateCampaign(array $payload): object
    {
        DB::table('email.campaigns')->upsert(
            [[
                'uuid' => (string) Str::uuid(),
                'correlation_id' => $payload['correlation_id'],
                'name' => $payload['name'],
                'type' => $payload['type'],
                'status' => 'queued',
                'subject' => $payload['subject'],
                'from_name' => $payload['sender']['name'],
                'from_email' => $payload['sender']['email'],
                'reply_to_email' => $payload['sender']['reply_to_email'],
                'template_id' => $payload['template_id'],
                'html_body_snapshot' => $payload['content']['html'],
                'text_body_snapshot' => $payload['content']['text'],
                'created_by' => $payload['created_by'],
                'started_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]],
            ['correlation_id'],
            ['updated_at']
        );

        return DB::table('email.campaigns')
            ->where('correlation_id', $payload['correlation_id'])
            ->firstOrFail();
    }

    /**
     * Cria ou atualiza o destinatário canônico do módulo.
     */
    private function firstOrCreateRecipient(array $recipient): int
    {
        DB::table('email.recipients')->upsert(
            [[
                'uuid' => (string) Str::uuid(),
                'correlation_id' => (string) Str::uuid(),
                'email' => $recipient['email'],
                'normalized_email' => $recipient['normalized_email'],
                'domain' => $recipient['domain'],
                'name' => $recipient['name'],
                'source' => $recipient['source'],
                'contact_origin' => $recipient['contact_origin'],
                'metadata_json' => json_encode($recipient['metadata'], JSON_THROW_ON_ERROR),
                'is_unsubscribed' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]],
            ['normalized_email'],
            ['email', 'domain', 'name', 'source', 'contact_origin', 'metadata_json', 'updated_at']
        );

        return (int) DB::table('email.recipients')
            ->where('normalized_email', $recipient['normalized_email'])
            ->value('id');
    }

    /**
     * Persiste o status de supressão por destinatário dentro da campanha.
     */
    private function upsertSuppressedCampaignRecipient(
        int $campaignId,
        int $recipientId,
        string $correlationId,
        array $recipient
    ): void {
        DB::table('email.campaign_recipients')->updateOrInsert(
            [
                'campaign_id' => $campaignId,
                'normalized_email' => $recipient['normalized_email'],
            ],
            [
                'uuid' => (string) Str::uuid(),
                'recipient_id' => $recipientId,
                'correlation_id' => $correlationId,
                'email' => $recipient['email'],
                'domain' => $recipient['domain'],
                'name' => $recipient['name'],
                'status' => 'suppressed',
                'suppression_reason' => $recipient['suppression_reason'],
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }

    /**
     * Busca supressões ativas.
     *
     * @param  array<int, string>  $emails
     * @return array<string, string>
     */
    private function loadSuppressedEmails(array $emails): array
    {
        if ($emails === []) {
            return [];
        }

        return DB::table('email.suppressions')
            ->select(['normalized_email', 'reason'])
            ->whereIn('normalized_email', $emails)
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->get()
            ->mapWithKeys(static fn ($row) => [
                $row->normalized_email => $row->reason,
            ])
            ->all();
    }

    /**
     * Busca destinatários marcados como unsubscribed.
     *
     * @param  array<int, string>  $emails
     * @return array<string, bool>
     */
    private function loadUnsubscribedEmails(array $emails): array
    {
        if ($emails === []) {
            return [];
        }

        return DB::table('email.recipients')
            ->select(['normalized_email'])
            ->whereIn('normalized_email', $emails)
            ->where('is_unsubscribed', true)
            ->get()
            ->mapWithKeys(static fn ($row) => [
                $row->normalized_email => true,
            ])
            ->all();
    }

    /**
     * Normaliza o remetente.
     */
    private function normalizeSender(array $sender): array
    {
        $email = $this->normalizeEmail($sender['email'] ?? null, 'sender.email');
        $replyTo = null;

        if (!empty($sender['reply_to_email'])) {
            $replyTo = $this->normalizeEmail($sender['reply_to_email'], 'sender.reply_to_email');
        }

        return [
            'name' => isset($sender['name']) ? trim((string) $sender['name']) : null,
            'email' => $email,
            'reply_to_email' => $replyTo,
        ];
    }

    /**
     * Aceita string simples ou array com html/text.
     */
    private function normalizeContent(mixed $content): array
    {
        if (is_string($content)) {
            $content = trim($content);

            if ($content === '') {
                throw ValidationException::withMessages([
                    'content' => 'O conteúdo do e-mail é obrigatório.',
                ]);
            }

            return [
                'html' => $content,
                'text' => strip_tags($content),
            ];
        }

        if (!is_array($content)) {
            throw ValidationException::withMessages([
                'content' => 'O conteúdo do e-mail é obrigatório.',
            ]);
        }

        $html = isset($content['html']) ? trim((string) $content['html']) : null;
        $text = isset($content['text']) ? trim((string) $content['text']) : null;

        if (($html === null || $html === '') && ($text === null || $text === '')) {
            throw ValidationException::withMessages([
                'content' => 'Informe conteúdo HTML, texto ou ambos.',
            ]);
        }

        return [
            'html' => $html,
            'text' => $text ?? ($html !== null ? strip_tags($html) : null),
        ];
    }

    /**
     * Normaliza e valida e-mail.
     */
    private function normalizeEmail(mixed $value, string $key): string
    {
        $email = trim((string) $value);

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw ValidationException::withMessages([
                $key => 'E-mail inválido.',
            ]);
        }

        return $email;
    }

    /**
     * Extrai domínio em lowercase.
     */
    private function extractDomain(string $email): string
    {
        $parts = explode('@', mb_strtolower($email));

        return $parts[1] ?? '';
    }

    /**
     * Gera UUID determinístico para idempotência quando o chamador não informar correlation_id.
     */
    private function makeDeterministicUuid(string $seed): string
    {
        $hash = sha1($seed);

        return sprintf(
            '%08s-%04s-5%03s-%04x-%012s',
            substr($hash, 0, 8),
            substr($hash, 8, 4),
            substr($hash, 13, 3),
            (hexdec(substr($hash, 16, 4)) & 0x3fff) | 0x8000,
            substr($hash, 20, 12)
        );
    }
}
