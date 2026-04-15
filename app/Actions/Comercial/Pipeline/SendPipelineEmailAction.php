<?php

namespace App\Actions\Comercial\Pipeline;

use App\Repositories\Comercial\PipelineRepository;
use App\Services\Comercial\PipelineEmailPdfService;
use App\Services\Email\BulkEmailService;
use DomainException;
use Illuminate\Support\Collection;

class SendPipelineEmailAction
{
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

        $recipient = $this->resolveRecipient($pipeline);

        if ($recipient === null) {
            throw new DomainException('Nenhum e-mail principal ativo foi encontrado para a pessoa da pipeline.');
        }

        $attachments = [];
        $attachmentNames = [];

        if ($sendRelacaoClientesPdf) {
            $attachment = $this->pipelineEmailPdfService->makeRelacaoClientesAttachment();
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
            'correlation_id' => $this->makeCorrelationId($pipeline->uuid, $subject, $recipient['email'], $attachmentNames),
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
        $messageHtml = $message !== '' ? '<p>' . nl2br(e($message)) . '</p>' : '';
        $messageText = $message !== '' ? "\n\n{$message}" : '';

        return [
            'html' => sprintf(
                '<p>Olá, %s.</p><p>Segue o material comercial solicitado em anexo: %s.</p>%s<p>Este envio foi gerado pelo módulo Comercial.</p>',
                e($name),
                e($listaAnexos),
                $messageHtml
            ),
            'text' => sprintf(
                "Olá, %s.\n\nSegue o material comercial solicitado em anexo: %s.%s\n\nEste envio foi gerado pelo módulo Comercial.",
                $name,
                $listaAnexos,
                $messageText
            ),
        ];
    }

    /**
     * @param  array<int, string>  $attachmentNames
     */
    private function makeCorrelationId(string $pipelineUuid, string $subject, string $email, array $attachmentNames): string
    {
        $seed = json_encode([
            'context' => 'comercial_pipeline_email',
            'pipeline_uuid' => $pipelineUuid,
            'subject' => $subject,
            'email' => mb_strtolower($email),
            'attachments' => $attachmentNames,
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

    private function displayName(object $pipeline): string
    {
        return (string) ($pipeline->pessoa?->juridica?->nome_fantasia
            ?: $pipeline->pessoa?->nome
            ?: $pipeline->nome_contato
            ?: 'cliente');
    }
}
