<?php

namespace App\Actions\Comercial\Pipeline;

use App\Actions\Comercial\Pipeline\Concerns\FormatsPipeline;
use App\Actions\Comercial\Pipeline\Concerns\ResolvesAuthenticatedUser;
use App\Models\Comercial\Pipeline\Pipeline;
use App\Repositories\Comercial\PipelineRepository;
use App\Services\Arquivos\ArquivoStorageService;
use App\Services\Comercial\PipelineAltaDirecaoNotificationService;
use App\Services\Comercial\PipelineAuditLogger;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class UpdatePipelineAction
{
    use FormatsPipeline;
    use ResolvesAuthenticatedUser;

    public function __construct(
        private readonly PipelineRepository $repository,
        private readonly PipelineAuditLogger $auditLogger,
        private readonly ArquivoStorageService $arquivoStorageService,
        private readonly PipelineAltaDirecaoNotificationService $pipelineAltaDirecaoNotificationService
    ) {
    }

    public function execute(string $uuid, array $data): array
    {
        $this->authenticatedUser();

        $pipeline = $this->repository->findByUuidOrFail($uuid);
        $this->assertPipelineIsActive($pipeline);

        $updatedPipeline = DB::transaction(function () use ($pipeline, $data) {
            return match ((int) $pipeline->funil) {
                2 => throw new DomainException(
                    'Os produtos da proposta devem ser gerenciados pelas rotas especificas de criacao e exclusao.'
                ),
                4 => $this->updateFunilAnaliseCredito($pipeline, $data),
                default => throw new DomainException('O pipeline nao pode ser alterado neste funil.'),
            };
        });

        return [
            'data' => $this->formatPipelineDetail($updatedPipeline),
        ];
    }

    private function assertPipelineIsActive(Pipeline $pipeline): void
    {
        if (!$pipeline->ativo) {
            throw new DomainException('A pipeline so pode ser alterada quando estiver ativa.');
        }
    }

    private function updateFunilAnaliseCredito(Pipeline $pipeline, array $data): Pipeline
    {
        if (!$this->hasAnalisePayload($data)) {
            throw new DomainException('Nenhum dado de analise de credito foi informado.');
        }

        $analiseCredito = $this->repository->firstOrCreateAnaliseCredito($pipeline);
        $analysisWasCreated = $analiseCredito->wasRecentlyCreated;
        $analysisBefore = $analysisWasCreated ? null : $analiseCredito->toArray();
        $analysisFields = $this->extractAnaliseCreditoFields($data);

        if ($analysisFields !== []) {
            $analiseCredito = $this->repository->updateAnaliseCredito($analiseCredito, $analysisFields);
            $this->auditLogger->log(
                $pipeline->uuid,
                $analysisWasCreated ? 'create' : 'update',
                'analise_credito',
                $analiseCredito->uuid,
                $analysisBefore,
                $analiseCredito->toArray()
            );
        } elseif ($analysisWasCreated) {
            $this->auditLogger->log(
                $pipeline->uuid,
                'create',
                'analise_credito',
                $analiseCredito->uuid,
                null,
                $analiseCredito->toArray()
            );
        }

        if (array_key_exists('referencias_comerciais', $data)) {
            $changes = $this->repository->replaceReferenciasComerciais(
                $analiseCredito,
                $data['referencias_comerciais'] ?? []
            );

            foreach ($changes['deleted'] as $referencia) {
                $this->auditLogger->log(
                    $pipeline->uuid,
                    'delete',
                    'referencias_comerciais',
                    $referencia->uuid,
                    $referencia->toArray(),
                    null
                );
            }

            foreach ($changes['created'] as $referencia) {
                $this->auditLogger->log(
                    $pipeline->uuid,
                    'create',
                    'referencias_comerciais',
                    $referencia->uuid,
                    null,
                    $referencia->toArray()
                );
            }
        }

        foreach ($this->analysisFileGroups() as $field => $prefix) {
            foreach ($this->normalizeFiles($data[$field] ?? []) as $file) {
                $meta = $this->arquivoStorageService->storeOne(
                    $file,
                    [
                        'context' => 'comercial',
                        'ref_type' => $prefix,
                        'ref_id' => $analiseCredito->uuid,
                    ],
                    (bool) config('arquivos.default_private', true)
                );

                $anexo = $this->repository->createAnaliseCreditoAnexo($analiseCredito, $meta['path']);
                $this->auditLogger->log(
                    $pipeline->uuid,
                    'create',
                    'analise_credito_anexo',
                    $anexo->uuid,
                    null,
                    $anexo->toArray()
                );
            }
        }

        DB::afterCommit(function () use ($pipeline): void {
            $this->pipelineAltaDirecaoNotificationService->notify($pipeline->uuid);
        });

        return $this->repository->findByUuidWithDetailsOrFail($pipeline->uuid);
    }

    private function extractAnaliseCreditoFields(array $data): array
    {
        $payload = [];

        foreach ([
            'analise_financeira',
            'parecer_juridico',
            'analise_risco',
            'analise_contabil',
            'limite_desejado',
            'parecer_analise',
            'observacoes_finais',
        ] as $field) {
            if (array_key_exists($field, $data)) {
                $payload[$field] = $data[$field];
            }
        }

        return $payload;
    }

    private function hasAnalisePayload(array $data): bool
    {
        foreach ([
            'analise_financeira',
            'parecer_juridico',
            'analise_risco',
            'analise_contabil',
            'limite_desejado',
            'parecer_analise',
            'observacoes_finais',
            'referencias_comerciais',
        ] as $field) {
            if (array_key_exists($field, $data)) {
                return true;
            }
        }

        foreach ([
            'anexos_analise_financeira',
            'anexos_parecer_juridico',
            'anexos_analise_risco',
            'anexos_analise_contabil',
        ] as $field) {
            if ($this->normalizeFiles($data[$field] ?? []) !== []) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, UploadedFile>|UploadedFile|null  $files
     * @return array<int, UploadedFile>
     */
    private function normalizeFiles(UploadedFile|array|null $files): array
    {
        if ($files instanceof UploadedFile) {
            return [$files];
        }

        if (!is_array($files)) {
            return [];
        }

        return array_values(array_filter($files, static fn ($file) => $file instanceof UploadedFile));
    }

    /**
     * @return array<string, string>
     */
    private function analysisFileGroups(): array
    {
        return [
            'anexos_analise_financeira' => 'analise-financeira',
            'anexos_parecer_juridico' => 'parecer-juridico',
            'anexos_analise_risco' => 'analise-risco',
            'anexos_analise_contabil' => 'analise-contabil',
        ];
    }
}
