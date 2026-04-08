<?php

namespace App\Actions\Faturamento\Fatura;

use App\Repositories\Faturamento\FaturaRepository;
use App\Services\Email\BulkEmailService;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SendFaturaEmailAction
{
    public function __construct(
        private readonly FaturaRepository $repository,
        private readonly BulkEmailService $bulkEmailService,
    ) {
    }

    public function execute(string $uuid, array $payload = []): array
    {
        $fatura = $this->repository->findByUuidOrFail($uuid, [
            'pessoa.juridica',
            'pessoa.emails',
            'produtoServico',
            'tipoFaturamento',
        ]);

        $recipients = $this->resolveRecipients($fatura, $payload);

        if ($recipients === []) {
            throw ValidationException::withMessages([
                'emails' => 'Nenhum destinatario elegivel foi encontrado para o envio da fatura.',
            ]);
        }

        $subject = $this->resolveSubject($fatura, $payload);
        $content = $this->buildContent($fatura, $payload);
        $correlationId = $this->makeCorrelationId($fatura->uuid, $subject, $recipients);

        $summary = $this->bulkEmailService->dispatch([
            'name' => sprintf('Envio de fatura %s', $fatura->serial ?? $fatura->uuid),
            'type' => 'fatura',
            'queue' => (string) config('queue.email_queues.transactional', 'mail-transactional'),
            'respect_unsubscribe' => false,
            'correlation_id' => $correlationId,
            'sender' => [
                'name' => (string) config('mail.from.name', config('app.name')),
                'email' => (string) config('mail.from.address', 'no-reply@example.com'),
                'reply_to_email' => (string) config('mail.from.address', 'no-reply@example.com'),
            ],
            'subject' => $subject,
            'content' => $content,
            'recipients' => $recipients,
        ]);

        return [
            'fatura_uuid' => $fatura->uuid,
            'fatura_serial' => $fatura->serial,
            'pessoa_uuid' => $fatura->pessoa_uuid,
            'pessoa_nome' => $fatura->pessoa?->juridica?->nome_fantasia ?: $fatura->pessoa?->nome,
            'assunto' => $subject,
            'fila' => (string) config('queue.email_queues.transactional', 'mail-transactional'),
            'destinatarios' => array_map(
                static fn (array $recipient): array => [
                    'email' => $recipient['email'],
                    'nome' => $recipient['name'] ?? null,
                ],
                $recipients
            ),
            'envio' => $summary,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function resolveRecipients(object $fatura, array $payload): array
    {
        $explicit = collect($payload['emails'] ?? [])
            ->filter(fn ($email) => is_string($email) && trim($email) !== '')
            ->map(fn (string $email): array => [
                'email' => trim($email),
                'name' => $fatura->pessoa?->juridica?->nome_fantasia ?: $fatura->pessoa?->nome,
                'source' => 'fatura_manual',
                'contact_origin' => 'faturamento_fatura',
                'metadata' => [
                    'fatura_uuid' => $fatura->uuid,
                    'fatura_serial' => $fatura->serial,
                ],
            ])
            ->values()
            ->all();

        if ($explicit !== []) {
            return $explicit;
        }

        /** @var Collection<int, object> $emails */
        $emails = collect($fatura->pessoa?->emails ?? [])
            ->filter(fn ($email) => (bool) ($email->ativo ?? false) === true)
            ->sortByDesc(fn ($email) => (bool) ($email->principal ?? false))
            ->values();

        return $emails
            ->map(fn ($email): array => [
                'email' => (string) $email->email,
                'name' => $fatura->pessoa?->juridica?->nome_fantasia ?: $fatura->pessoa?->nome,
                'source' => 'fatura_cadastro_pessoa',
                'contact_origin' => 'faturamento_fatura',
                'metadata' => [
                    'fatura_uuid' => $fatura->uuid,
                    'fatura_serial' => $fatura->serial,
                    'email_uuid' => $email->uuid ?? null,
                    'email_tipo' => $email->tipo ?? null,
                ],
            ])
            ->all();
    }

    private function resolveSubject(object $fatura, array $payload): string
    {
        $subject = trim((string) ($payload['assunto'] ?? ''));

        if ($subject !== '') {
            return $subject;
        }

        $serial = $fatura->serial ? ' #' . $fatura->serial : '';

        return sprintf(
            'Fatura%s - %s',
            $serial,
            $fatura->produtoServico?->nome ?? 'Servico'
        );
    }

    /**
     * @return array{html:string,text:string}
     */
    private function buildContent(object $fatura, array $payload): array
    {
        $nomePessoa = $fatura->pessoa?->juridica?->nome_fantasia ?: $fatura->pessoa?->nome ?: 'cliente';
        $mensagem = trim((string) ($payload['mensagem'] ?? ''));
        $mensagemHtml = $mensagem !== '' ? '<p>' . nl2br(e($mensagem)) . '</p>' : '';
        $mensagemText = $mensagem !== '' ? "\n\n{$mensagem}" : '';

        $serial = $fatura->serial ?: $fatura->uuid;
        $vencimento = optional($fatura->data_vencimento)->format('d/m/Y') ?? '-';
        $periodoInicio = optional($fatura->periodo_inicio)->format('d/m/Y') ?? '-';
        $periodoFim = optional($fatura->periodo_fim)->format('d/m/Y') ?? '-';
        $valorFinal = number_format((float) $fatura->valor_final, 2, ',', '.');

        return [
            'html' => sprintf(
                '<p>Olá, %s.</p><p>Sua fatura está disponível para conferência.</p>%s<ul><li>Fatura: %s</li><li>Produto/Serviço: %s</li><li>Período: %s a %s</li><li>Vencimento: %s</li><li>Valor final: R$ %s</li></ul><p>Este envio foi gerado pelo módulo interno de faturamento.</p>',
                e($nomePessoa),
                $mensagemHtml,
                e((string) $serial),
                e((string) ($fatura->produtoServico?->nome ?? 'N/A')),
                e($periodoInicio),
                e($periodoFim),
                e($vencimento),
                e($valorFinal),
            ),
            'text' => sprintf(
                "Olá, %s.\n\nSua fatura está disponível para conferência.%s\n\nFatura: %s\nProduto/Serviço: %s\nPeríodo: %s a %s\nVencimento: %s\nValor final: R$ %s\n\nEste envio foi gerado pelo módulo interno de faturamento.",
                $nomePessoa,
                $mensagemText,
                $serial,
                $fatura->produtoServico?->nome ?? 'N/A',
                $periodoInicio,
                $periodoFim,
                $vencimento,
                $valorFinal,
            ),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $recipients
     */
    private function makeCorrelationId(string $faturaUuid, string $subject, array $recipients): string
    {
        $seed = json_encode([
            'context' => 'fatura_email',
            'fatura_uuid' => $faturaUuid,
            'subject' => $subject,
            'recipients' => collect($recipients)
                ->pluck('email')
                ->map(fn ($email) => mb_strtolower((string) $email))
                ->sort()
                ->values()
                ->all(),
        ], JSON_THROW_ON_ERROR);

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
