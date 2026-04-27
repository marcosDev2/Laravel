<?php

namespace App\Actions\Comercial\Pipeline;

use App\Repositories\Comercial\PipelineRepository;
use App\Services\Comercial\PipelineEmailPdfService;
use App\Services\Email\BulkEmailService;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class SendPipelineEmailAction
{
    private const ALLOWED_MESSAGE_HTML_TAGS = '<p><div><br><strong><b><em><i><u><ul><ol><li>';

    public function __construct(
        private readonly PipelineRepository $repository,
        private readonly BulkEmailService $bulkEmailService,
        private readonly PipelineEmailPdfService $pipelineEmailPdfService,
    ) {
    }

    public function execute(string $uuid, array $payload = []): array
    {
        $pipeline = $this->repository->findByUuidWithDetailsOrFail($uuid);
        $pipeline->loadMissing([
            'consultorVenda',
            'pessoa.juridica',
            'pessoa.emails',
            'pessoa.enderecos.cidade.estado',
            'produtos.produtoServico',
            'produtos.detalhe.tipoFaturamento.dias.planoPagamento',
        ]);

        $this->assertCanSend($pipeline);

        $sendRelacaoClientesPdf = array_key_exists('enviar_relacao_clientes_pdf', $payload)
            ? (bool) $payload['enviar_relacao_clientes_pdf']
            : true;
        $sendApresentacaoComercialPdf = array_key_exists('enviar_apresentacao_comercial_pdf', $payload)
            ? (bool) $payload['enviar_apresentacao_comercial_pdf']
            : true;

        if (!$sendRelacaoClientesPdf && !$sendApresentacaoComercialPdf) {
            throw new DomainException('Selecione ao menos um PDF para envio.');
        }

        $relacaoClientesOptions = $sendRelacaoClientesPdf
            ? $this->pipelineEmailPdfService->resolveRelacaoClientesOptions($payload)
            : [
                'incluir_postos' => true,
                'incluir_transportadoras' => true,
            ];

        $recipient = $this->resolveRecipient($pipeline);

        if ($recipient === null) {
            throw new DomainException('Nenhum e-mail principal ativo foi encontrado para a pessoa da pipeline.');
        }

        $attachments = [];
        $attachmentNames = [];

        if ($sendRelacaoClientesPdf) {
            $attachment = $this->pipelineEmailPdfService->makeRelacaoClientesAttachment(
                $relacaoClientesOptions['incluir_postos'],
                $relacaoClientesOptions['incluir_transportadoras']
            );
            $attachments[] = $attachment;
            $attachmentNames[] = $attachment['filename'];
        }

        if ($sendApresentacaoComercialPdf) {
            $attachment = $this->pipelineEmailPdfService->makeApresentacaoComercialAttachment($pipeline);
            $attachments[] = $attachment;
            $attachmentNames[] = $attachment['filename'];
        }

        $subject = $this->resolveSubject($pipeline, $payload);
        $content = $this->buildContent($pipeline, $payload, $attachmentNames);
        $summary = $this->bulkEmailService->dispatch([
            'name' => sprintf('Envio comercial pipeline %s', $pipeline->uuid),
            'type' => 'comercial_pipeline',
            'queue' => (string) config('queue.email_queues.transactional', 'mail-transactional'),
            'respect_unsubscribe' => false,
            'correlation_id' => (string) Str::uuid(),
            'sender' => [
                'name' => (string) config('mail.from.name', config('app.name')),
                'email' => (string) config('mail.from.address', 'no-reply@example.com'),
                'reply_to_email' => (string) config('mail.from.address', 'no-reply@example.com'),
            ],
            'subject' => $subject,
            'content' => $content,
            'recipients' => [$recipient],
            'attachments' => $attachments,
        ]);

        return [
            'pipeline_uuid' => $pipeline->uuid,
            'pessoa_uuid' => $pipeline->pessoa_uuid,
            'pessoa_nome' => $this->displayName($pipeline),
            'assunto' => $subject,
            'fila' => (string) config('queue.email_queues.transactional', 'mail-transactional'),
            'destinatarios' => [
                [
                    'email' => $recipient['email'],
                    'nome' => $recipient['name'],
                ],
            ],
            'anexos' => [
                'enviar_relacao_clientes_pdf' => $sendRelacaoClientesPdf,
                'enviar_apresentacao_comercial_pdf' => $sendApresentacaoComercialPdf,
                'relacao_clientes_incluir_postos' => $relacaoClientesOptions['incluir_postos'],
                'relacao_clientes_incluir_transportadoras' => $relacaoClientesOptions['incluir_transportadoras'],
                'arquivos' => $attachmentNames,
            ],
            'envio' => $summary,
        ];
    }

    private function assertCanSend(object $pipeline): void
    {
        if (!(bool) $pipeline->ativo) {
            throw new DomainException('O e-mail comercial so pode ser enviado para pipeline ativa.');
        }

        if ((int) $pipeline->funil !== 2) {
            throw new DomainException('O e-mail comercial so pode ser enviado quando a pipeline estiver no funil 2.');
        }
    }

    /**
     * @return array{email:string,name:string,source:string,contact_origin:string,metadata:array<string,mixed>}|null
     */
    private function resolveRecipient(object $pipeline): ?array
    {
        /** @var Collection<int, object> $emails */
        $emails = collect($pipeline->pessoa?->emails ?? [])
            ->filter(fn ($email) => (bool) ($email->ativo ?? false) === true)
            ->where('principal', true)
            ->values();

        $email = $emails->first();

        if ($email === null) {
            return null;
        }

        return [
            'email' => (string) $email->email,
            'name' => $this->displayName($pipeline),
            'source' => 'comercial_pipeline_principal_email',
            'contact_origin' => 'comercial_pipeline',
            'metadata' => [
                'pipeline_uuid' => $pipeline->uuid,
                'pessoa_uuid' => $pipeline->pessoa_uuid,
                'email_uuid' => $email->uuid ?? null,
            ],
        ];
    }

    private function resolveSubject(object $pipeline, array $payload): string
    {
        $subject = trim((string) ($payload['assunto'] ?? ''));

        if ($subject !== '') {
            return $subject;
        }

        return sprintf('Apresentacao Comercial - %s', $this->displayName($pipeline));
    }

    /**
     * @param  array<int, string>  $attachmentNames
     * @return array{html:string,text:string}
     */
    private function buildContent(object $pipeline, array $payload, array $attachmentNames): array
    {
        $message = trim((string) ($payload['mensagem'] ?? ''));
        $name = $this->displayName($pipeline);
        $listaAnexos = implode(', ', $attachmentNames);
        $formattedMessage = $this->formatMessage($message);
        $messageHtml = $formattedMessage['html'] !== '' ? $formattedMessage['html'] : '';
        $messageText = $formattedMessage['text'] !== '' ? "\n\n{$formattedMessage['text']}" : '';

        return [
            'html' => sprintf(
                '<p>Olá, %s.</p><p>Segue o material comercial solicitado em anexo: %s.</p>%s<p>Este envio foi gerado pelo módulo Comercial.</p>%s',
                e($name),
                e($listaAnexos),
                $messageHtml,
                $this->consultorSignatureHtml($pipeline)
            ),
            'text' => sprintf(
                "Olá, %s.\n\nSegue o material comercial solicitado em anexo: %s.%s\n\nEste envio foi gerado pelo módulo Comercial.%s",
                $name,
                $listaAnexos,
                $messageText,
                $this->consultorSignatureText($pipeline)
            ),
        ];
    }

    private function consultorSignatureHtml(object $pipeline): string
    {
        $consultor = $pipeline->consultorVenda;

        if ($consultor === null) {
            return '';
        }

        $lines = [sprintf('<strong>%s</strong>', e((string) $consultor->nome))];

        if (trim((string) $consultor->email) !== '') {
            $lines[] = e((string) $consultor->email);
        }

        if (trim((string) $consultor->telefone) !== '') {
            $lines[] = e((string) $consultor->telefone);
        }

        return sprintf('<p>Assinado por:<br>%s</p>', implode('<br>', $lines));
    }

    private function consultorSignatureText(object $pipeline): string
    {
        $consultor = $pipeline->consultorVenda;

        if ($consultor === null) {
            return '';
        }

        $lines = [(string) $consultor->nome];

        if (trim((string) $consultor->email) !== '') {
            $lines[] = (string) $consultor->email;
        }

        if (trim((string) $consultor->telefone) !== '') {
            $lines[] = (string) $consultor->telefone;
        }

        return "\n\nAssinado por:\n" . implode("\n", $lines);
    }

    /**
     * @return array{html:string,text:string}
     */
    private function formatMessage(string $message): array
    {
        if ($message === '') {
            return [
                'html' => '',
                'text' => '',
            ];
        }

        if (!$this->looksLikeHtml($message)) {
            return [
                'html' => '<p>' . nl2br(e($message)) . '</p>',
                'text' => $message,
            ];
        }

        $html = $this->sanitizeMessageHtml($message);

        if ($html === '') {
            $plainText = trim(strip_tags($message));

            return [
                'html' => $plainText !== '' ? '<p>' . nl2br(e($plainText)) . '</p>' : '',
                'text' => $plainText,
            ];
        }

        return [
            'html' => $html,
            'text' => $this->convertHtmlToText($html),
        ];
    }

    private function looksLikeHtml(string $message): bool
    {
        return preg_match('/<\s*\/?\s*[a-zA-Z][^>]*>/', $message) === 1;
    }

    private function sanitizeMessageHtml(string $message): string
    {
        $sanitized = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', '', $message) ?? $message;
        $sanitized = preg_replace('/<!--.*?-->/s', '', $sanitized) ?? $sanitized;
        $sanitized = strip_tags($sanitized, self::ALLOWED_MESSAGE_HTML_TAGS);
        $sanitized = preg_replace('/<\s*(p|div|strong|b|em|i|u|ul|ol|li)(?:\s+[^>]*)?>/i', '<$1>', $sanitized) ?? $sanitized;
        $sanitized = preg_replace('/<\s*\/\s*(p|div|strong|b|em|i|u|ul|ol|li)\s*>/i', '</$1>', $sanitized) ?? $sanitized;
        $sanitized = preg_replace('/<\s*br\s*\/?\s*>/i', '<br>', $sanitized) ?? $sanitized;

        return trim($sanitized);
    }

    private function convertHtmlToText(string $html): string
    {
        $text = preg_replace('/<\s*br\s*\/?\s*>/i', "\n", $html) ?? $html;
        $text = preg_replace('/<\s*\/\s*(p|div)\s*>/i', "\n\n", $text) ?? $text;
        $text = preg_replace('/<\s*li\s*>/i', '- ', $text) ?? $text;
        $text = preg_replace('/<\s*\/\s*li\s*>/i', "\n", $text) ?? $text;
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/[ \t]+\n/u", "\n", $text) ?? $text;
        $text = preg_replace("/\n{3,}/u", "\n\n", $text) ?? $text;

        return trim($text);
    }

    private function displayName(object $pipeline): string
    {
        return (string) ($pipeline->pessoa?->juridica?->nome_fantasia
            ?: $pipeline->pessoa?->nome
            ?: $pipeline->nome_contato
            ?: 'cliente');
    }
}
