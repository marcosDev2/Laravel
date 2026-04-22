<?php

namespace App\Services\Comercial;

use App\Models\Comercial\Pipeline\Pipeline;
use App\Repositories\Comercial\PipelineRepository;
use App\Repositories\Comercial\ResponsavelAltaDirecaoRepository;
use App\Services\Email\BulkEmailService;
use App\Support\Comercial\PipelineFunilCatalog;
use Illuminate\Support\Str;

class PipelineAltaDirecaoNotificationService
{
    public function __construct(
        private readonly PipelineRepository $pipelineRepository,
        private readonly ResponsavelAltaDirecaoRepository $responsavelAltaDirecaoRepository,
        private readonly BulkEmailService $bulkEmailService,
    ) {
    }

    public function notify(string $pipelineUuid): void
    {
        $responsaveis = $this->responsavelAltaDirecaoRepository->allActive();
        if ($responsaveis->isEmpty()) {
            return;
        }

        $pipeline = $this->pipelineRepository->findByUuidOrFail($pipelineUuid);
        $pipeline->loadMissing([
            'pessoa.juridica',
            'analiseCredito',
        ]);

        if ($pipeline->analiseCredito === null) {
            return;
        }

        $this->bulkEmailService->dispatch([
            'name' => sprintf('Notificacao alta direcao pipeline %s', $pipeline->uuid),
            'type' => 'comercial_pipeline_alta_direcao',
            'queue' => (string) config('queue.email_queues.transactional', 'mail-transactional'),
            'respect_unsubscribe' => false,
            'correlation_id' => (string) Str::uuid(),
            'sender' => [
                'name' => (string) config('mail.from.name', config('app.name')),
                'email' => (string) config('mail.from.address', 'no-reply@example.com'),
                'reply_to_email' => (string) config('mail.from.address', 'no-reply@example.com'),
            ],
            'subject' => $this->resolveSubject($pipeline),
            'content' => $this->buildContent($pipeline),
            'recipients' => $responsaveis->map(fn ($responsavel) => [
                'email' => (string) $responsavel->email,
                'name' => (string) $responsavel->nome,
                'source' => 'comercial_responsavel_alta_direcao',
                'contact_origin' => 'comercial_pipeline_alta_direcao',
                'metadata' => [
                    'pipeline_uuid' => $pipeline->uuid,
                    'pessoa_uuid' => $pipeline->pessoa_uuid,
                    'responsavel_uuid' => $responsavel->uuid,
                ],
            ])->all(),
        ]);
    }

    private function resolveSubject(Pipeline $pipeline): string
    {
        return sprintf('Analise de Credito - Alta Direcao - %s', $this->displayName($pipeline));
    }

    /**
     * @return array{html:string,text:string}
     */
    private function buildContent(Pipeline $pipeline): array
    {
        $analise = $pipeline->analiseCredito;

        $items = [
            'Pessoa/Empresa' => $this->displayName($pipeline),
            'Pipeline UUID' => $pipeline->uuid,
            'Funil atual' => sprintf('%d - %s', (int) $pipeline->funil, PipelineFunilCatalog::titulo((int) $pipeline->funil)),
            'Limite desejado' => $analise->limite_desejado !== null ? (string) $analise->limite_desejado : null,
            'Parecer da analise' => $analise->parecer_analise,
            'Observacoes finais' => $analise->observacoes_finais,
        ];

        $htmlItems = [];
        $textItems = [];

        foreach ($items as $label => $value) {
            if ($value === null || trim((string) $value) === '') {
                continue;
            }

            $htmlValue = nl2br(e((string) $value));
            $htmlItems[] = sprintf('<li><strong>%s:</strong> %s</li>', e($label), $htmlValue);
            $textItems[] = sprintf('%s: %s', $label, (string) $value);
        }

        return [
            'html' => sprintf(
                '<p>Uma analise de credito do Comercial foi atualizada e requer avaliacao da alta direcao.</p><ul>%s</ul><p>Este envio foi gerado automaticamente pelo modulo Comercial.</p>',
                implode('', $htmlItems)
            ),
            'text' => sprintf(
                "Uma analise de credito do Comercial foi atualizada e requer avaliacao da alta direcao.\n\n%s\n\nEste envio foi gerado automaticamente pelo modulo Comercial.",
                implode("\n", $textItems)
            ),
        ];
    }

    private function displayName(Pipeline $pipeline): string
    {
        return (string) ($pipeline->pessoa?->juridica?->nome_fantasia
            ?: $pipeline->pessoa?->nome
            ?: $pipeline->nome_contato
            ?: 'cliente');
    }
}
