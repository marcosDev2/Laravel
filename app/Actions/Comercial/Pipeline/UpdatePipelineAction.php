<?php

namespace App\Actions\Comercial\Pipeline;

use App\Actions\Comercial\Pipeline\Concerns\FormatsPipeline;
use App\Actions\Comercial\Pipeline\Concerns\ResolvesAuthenticatedUser;
use App\Models\Comercial\Pipeline\Pipeline;
use App\Repositories\Comercial\PipelineRepository;
use App\Services\Arquivos\ArquivoStorageService;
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
        private readonly ArquivoStorageService $arquivoStorageService
    ) {
    }

    public function execute(string $uuid, array $data): array
    {
        $this->authenticatedUser();

        $pipeline = $this->repository->findByUuidOrFail($uuid);

        $updatedPipeline = DB::transaction(function () use ($pipeline, $data) {
            return match ((int) $pipeline->funil) {
                2 => $this->updateFunilProposta($pipeline, $data),
                4 => $this->updateFunilAnaliseCredito($pipeline, $data),
                default => throw new DomainException('O pipeline nao pode ser alterado neste funil.'),
            };
        });

        return [
            'data' => $this->formatPipelineDetail($updatedPipeline),
        ];
    }

    private function updateFunilProposta(Pipeline $pipeline, array $data): Pipeline
    {
        $produtosPayload = $data['produtos'] ?? [];
        if ($produtosPayload === []) {
            throw new DomainException('Informe ao menos um produto para a etapa de proposta.');
        }

        foreach ($produtosPayload as $item) {
            if (!$this->repository->produtoServicoAtivoExists($item['produto_servicos_uuid'])) {
                throw new DomainException('Um dos produtos/servicos informados nao foi encontrado ou esta inativo.');
            }

            if (!$this->repository->planoPagamentoAtivoExists($item['detalhe']['plano_pagamento_uuid'])) {
                throw new DomainException('Um dos planos de pagamento informados nao foi encontrado ou esta inativo.');
            }

            if (!$this->repository->tipoFaturamentoAtivoExists($item['detalhe']['tipo_faturamento_uuid'])) {
                throw new DomainException('Um dos tipos de faturamento informados nao foi encontrado ou esta inativo.');
            }
        }

        $changes = $this->repository->syncProdutos($pipeline, $produtosPayload);

        foreach ($changes['created_produtos'] as $produto) {
            $this->auditLogger->log($pipeline->uuid, 'create', 'pipeline_produto', $produto->uuid, null, $produto->toArray());
        }

        foreach ($changes['updated_produtos'] as $change) {
            $this->auditLogger->log(
                $pipeline->uuid,
                'update',
                'pipeline_produto',
                $change['after']->uuid,
                $change['before'],
                $change['after']->toArray()
            );
        }

        foreach ($changes['deleted_produtos'] as $produto) {
            $this->auditLogger->log($pipeline->uuid, 'delete', 'pipeline_produto', $produto->uuid, $produto->toArray(), null);
        }

        foreach ($changes['created_detalhes'] as $detalhe) {
            $this->auditLogger->log(
                $pipeline->uuid,
                'create',
                'pipeline_produto_detalhe',
                $detalhe->uuid,
                null,
                $detalhe->toArray()
            );
        }

        foreach ($changes['updated_detalhes'] as $change) {
            $this->auditLogger->log(
                $pipeline->uuid,
                'update',
                'pipeline_produto_detalhe',
                $change['after']->uuid,
                $change['before'],
                $change['after']->toArray()
            );
        }

        foreach ($changes['deleted_detalhes'] as $detalhe) {
            $this->auditLogger->log(
                $pipeline->uuid,
                'delete',
                'pipeline_produto_detalhe',
                $detalhe->uuid,
                $detalhe->toArray(),
                null
            );
        }

        return $this->repository->findByUuidWithDetailsOrFail($pipeline->uuid);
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

        if (array_key_exists('parecer_alta_direcao', $data)) {
            $parecerPayload = $data['parecer_alta_direcao'];
            $this->assertParecerPayload($parecerPayload);

            $parecerChange = $this->repository->upsertParecerAltaDirecao($analiseCredito, $parecerPayload);
            $this->auditLogger->log(
                $pipeline->uuid,
                $parecerChange['before'] ? 'update' : 'create',
                'parecer_alta_direcao',
                $parecerChange['after']->uuid,
                $parecerChange['before'],
                $parecerChange['after']->toArray()
            );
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

        $parecerAtual = $analiseCredito->fresh('parecerAltaDirecao')->parecerAltaDirecao;
        if ($parecerAtual?->parecer === 'ALTERAR') {
            $novoFunil = match ($parecerAtual->motivo_alterar) {
                'ALTERACAO_PRODUTO' => 2,
                'ALTERACAO_DOCUMENTACAO' => 3,
                default => 4,
            };

            if ($novoFunil !== (int) $pipeline->funil) {
                $beforePipeline = $pipeline->toArray();
                $pipeline = $this->repository->update($pipeline, ['funil' => $novoFunil]);
                $this->repository->createTransacaoFunil($pipeline, $novoFunil);
                $this->auditLogger->log(
                    $pipeline->uuid,
                    'update',
                    'pipeline',
                    $pipeline->uuid,
                    $beforePipeline,
                    $pipeline->toArray()
                );
            }
        }

        return $this->repository->findByUuidWithDetailsOrFail($pipeline->uuid);
    }

    private function extractAnaliseCreditoFields(array $data): array
    {
        $payload = [];

        foreach (['analise_financeira', 'parecer_juridico', 'analise_risco', 'observacoes_finais'] as $field) {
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
            'observacoes_finais',
            'referencias_comerciais',
            'parecer_alta_direcao',
        ] as $field) {
            if (array_key_exists($field, $data)) {
                return true;
            }
        }

        foreach ([
            'anexos_analise_financeira',
            'anexos_parecer_juridico',
            'anexos_analise_risco',
        ] as $field) {
            if ($this->normalizeFiles($data[$field] ?? []) !== []) {
                return true;
            }
        }

        return false;
    }

    private function assertParecerPayload(array $payload): void
    {
        if (($payload['parecer'] ?? null) === 'ALTERAR' && empty($payload['motivo_alterar'])) {
            throw new DomainException('O motivo_alterar e obrigatorio quando o parecer for ALTERAR.');
        }

        if (($payload['parecer'] ?? null) !== 'ALTERAR' && !empty($payload['motivo_alterar'])) {
            throw new DomainException('motivo_alterar so pode ser informado quando o parecer for ALTERAR.');
        }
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
        ];
    }
}
