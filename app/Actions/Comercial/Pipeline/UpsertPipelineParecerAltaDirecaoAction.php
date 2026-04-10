<?php

namespace App\Actions\Comercial\Pipeline;

use App\Actions\Comercial\Pipeline\Concerns\FormatsPipeline;
use App\Actions\Comercial\Pipeline\Concerns\ResolvesAuthenticatedUser;
use App\Models\Comercial\Pipeline\Pipeline;
use App\Models\Comercial\Pipeline\PipelineProduto;
use App\Repositories\Comercial\PipelineRepository;
use App\Repositories\Faturamento\ParametroFaturaRepository;
use App\Services\Comercial\PipelineAuditLogger;
use DomainException;
use Illuminate\Support\Facades\DB;

class UpsertPipelineParecerAltaDirecaoAction
{
    use FormatsPipeline;
    use ResolvesAuthenticatedUser;

    public function __construct(
        private readonly PipelineRepository $repository,
        private readonly ParametroFaturaRepository $parametroFaturaRepository,
        private readonly PipelineAuditLogger $auditLogger
    ) {
    }

    public function execute(string $uuid, array $data): array
    {
        $this->authenticatedUser();

        $pipeline = $this->repository->findByUuidWithDetailsOrFail($uuid);
        $this->assertPipelineCanReceiveParecer($pipeline);
        $this->assertApprovalCanBeEffectivated($pipeline, $data['parecer']);

        $pipeline = DB::transaction(function () use ($pipeline, $data) {
            $analiseCredito = $this->repository->firstOrCreateAnaliseCredito($pipeline);
            if ($analiseCredito->wasRecentlyCreated) {
                $this->auditLogger->log(
                    $pipeline->uuid,
                    'create',
                    'analise_credito',
                    $analiseCredito->uuid,
                    null,
                    $analiseCredito->toArray()
                );
            }

            $payload = [
                'parecer' => $data['parecer'],
                'motivo_alterar' => $data['parecer'] === 'ALTERAR' ? $data['motivo_alterar'] : null,
                'observacoes' => $data['observacoes'] ?? null,
                'motivo_reprovacao_uuid' => $data['parecer'] === 'REPROVADO'
                    ? $data['motivo_reprovacao_uuid']
                    : null,
            ];

            $parecerChange = $this->repository->upsertParecerAltaDirecao($analiseCredito, $payload);
            $this->auditLogger->log(
                $pipeline->uuid,
                $parecerChange['before'] ? 'update' : 'create',
                'parecer_alta_direcao',
                $parecerChange['after']->uuid,
                $parecerChange['before'],
                $parecerChange['after']->toArray()
            );

            if ($payload['parecer'] === 'APROVADO') {
                $this->effectivateApprovedProdutos($pipeline);
            }

            $pipeline = $this->applyParecerDecision($pipeline, $payload);

            return $this->repository->findByUuidWithDetailsOrFail($pipeline->uuid);
        });

        return [
            'data' => $this->formatPipelineDetail($pipeline),
        ];
    }

    private function assertPipelineCanReceiveParecer(Pipeline $pipeline): void
    {
        if ((int) $pipeline->funil !== 4 || !$pipeline->ativo) {
            throw new DomainException(
                'O parecer da alta direcao so pode ser informado para pipeline ativa no funil 4.'
            );
        }
    }

    private function assertApprovalCanBeEffectivated(Pipeline $pipeline, string $parecer): void
    {
        if ($parecer !== 'APROVADO') {
            return;
        }

        $produtos = $pipeline->produtos->values();
        if ($produtos->isEmpty()) {
            throw new DomainException(
                'A aprovacao da analise exige ao menos um produto ativo com detalhe completo na proposta.'
            );
        }

        $produtoInvalido = $produtos->first(function (PipelineProduto $produto): bool {
            return !$produto->detalhe
                || empty($produto->detalhe->plano_pagamento_uuid)
                || empty($produto->detalhe->tipo_faturamento_uuid)
                || $produto->detalhe->taxa === null
                || empty($produto->detalhe->historico_uuid_lancamento)
                || empty($produto->detalhe->categoria_financeira_uuid_lancamento)
                || empty($produto->detalhe->centro_custo_uuid_lancamento)
                || empty($produto->detalhe->conta_fluxo_uuid_lancamento)
                || empty($produto->detalhe->historico_uuid_consumo)
                || empty($produto->detalhe->categoria_financeira_uuid_consumo)
                || empty($produto->detalhe->centro_custo_uuid_consumo)
                || empty($produto->detalhe->conta_fluxo_uuid_consumo);
        });

        if ($produtoInvalido) {
            throw new DomainException(
                'Todos os produtos ativos da proposta devem possuir plano de pagamento, tipo de faturamento, taxa e configuracao financeira completa para efetivacao.'
            );
        }
    }

    private function effectivateApprovedProdutos(Pipeline $pipeline): void
    {
        foreach ($pipeline->produtos as $produto) {
            $detalhe = $produto->detalhe;

            $this->parametroFaturaRepository->replaceActiveForPessoaProduto([
                'pessoa_uuid' => $pipeline->pessoa_uuid,
                'produto_servicos_uuid' => $produto->produto_servicos_uuid,
                'plano_pagamento_uuid' => $detalhe->plano_pagamento_uuid,
                'tipo_faturamento_uuid' => $detalhe->tipo_faturamento_uuid,
                'taxa' => $detalhe->taxa,
                'historico_uuid_lancamento' => $detalhe->historico_uuid_lancamento,
                'categoria_financeira_uuid_lancamento' => $detalhe->categoria_financeira_uuid_lancamento,
                'centro_custo_uuid_lancamento' => $detalhe->centro_custo_uuid_lancamento,
                'conta_fluxo_uuid_lancamento' => $detalhe->conta_fluxo_uuid_lancamento,
                'historico_uuid_consumo' => $detalhe->historico_uuid_consumo,
                'categoria_financeira_uuid_consumo' => $detalhe->categoria_financeira_uuid_consumo,
                'centro_custo_uuid_consumo' => $detalhe->centro_custo_uuid_consumo,
                'conta_fluxo_uuid_consumo' => $detalhe->conta_fluxo_uuid_consumo,
            ]);
        }
    }

    private function applyParecerDecision(Pipeline $pipeline, array $payload): Pipeline
    {
        $changes = [];

        if ($payload['parecer'] === 'APROVADO') {
            $changes['funil'] = 5;
        }

        if ($payload['parecer'] === 'ALTERAR') {
            $targetFunil = match ($payload['motivo_alterar']) {
                'ALTERACAO_PRODUTO' => 2,
                'ALTERACAO_DOCUMENTACAO' => 3,
                default => 4,
            };

            if ($targetFunil !== (int) $pipeline->funil) {
                $changes['funil'] = $targetFunil;
            }
        }

        if ($payload['parecer'] === 'REPROVADO') {
            $changes['ativo'] = false;
        }

        if ($changes === []) {
            return $pipeline;
        }

        $before = $pipeline->toArray();
        $pipeline = $this->repository->update($pipeline, $changes);

        if (array_key_exists('funil', $changes)) {
            $this->repository->createTransacaoFunil($pipeline, (int) $changes['funil']);
        }

        $this->auditLogger->log(
            $pipeline->uuid,
            'update',
            'pipeline',
            $pipeline->uuid,
            $before,
            $pipeline->toArray()
        );

        return $pipeline;
    }
}
