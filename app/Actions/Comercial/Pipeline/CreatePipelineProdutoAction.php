<?php

namespace App\Actions\Comercial\Pipeline;

use App\Actions\Comercial\Pipeline\Concerns\FormatsPipeline;
use App\Actions\Comercial\Pipeline\Concerns\ResolvesAuthenticatedUser;
use App\Repositories\Comercial\PipelineRepository;
use App\Services\Faturamento\ParametroFaturaFinanceiroValidator;
use App\Services\Comercial\PipelineAuditLogger;
use DomainException;
use Illuminate\Support\Facades\DB;

class CreatePipelineProdutoAction
{
    use FormatsPipeline;
    use ResolvesAuthenticatedUser;

    public function __construct(
        private readonly PipelineRepository $repository,
        private readonly PipelineAuditLogger $auditLogger,
        private readonly ParametroFaturaFinanceiroValidator $parametroFaturaFinanceiroValidator,
    ) {
    }

    public function execute(string $pipelineUuid, array $data): array
    {
        $this->authenticatedUser();

        $pipeline = $this->repository->findByUuidOrFail($pipelineUuid);
        $this->assertCanManageProdutos($pipeline);
        $this->assertForeignKeys($pipeline->uuid, $data);

        $produto = DB::transaction(function () use ($pipeline, $data) {
            $produto = $this->repository->createPipelineProduto($pipeline, [
                'produto_servicos_uuid' => $data['produto_servicos_uuid'],
            ]);

            $detalhe = $this->repository->createPipelineProdutoDetalhe($produto, [
                'plano_pagamento_uuid' => $data['plano_pagamento_uuid'],
                'tipo_faturamento_uuid' => $data['tipo_faturamento_uuid'],
                'taxa' => $data['taxa'],
                'historico_uuid_lancamento' => $data['historico_uuid_lancamento'],
                'categoria_financeira_uuid_lancamento' => $data['categoria_financeira_uuid_lancamento'],
                'centro_custo_uuid_lancamento' => $data['centro_custo_uuid_lancamento'],
                'conta_fluxo_uuid_lancamento' => $data['conta_fluxo_uuid_lancamento'],
                'historico_uuid_consumo' => $data['historico_uuid_consumo'],
                'categoria_financeira_uuid_consumo' => $data['categoria_financeira_uuid_consumo'],
                'centro_custo_uuid_consumo' => $data['centro_custo_uuid_consumo'],
                'conta_fluxo_uuid_consumo' => $data['conta_fluxo_uuid_consumo'],
            ]);

            $this->auditLogger->log($pipeline->uuid, 'create', 'pipeline_produto', $produto->uuid, null, $produto->toArray());
            $this->auditLogger->log($pipeline->uuid, 'create', 'pipeline_produto_detalhe', $detalhe->uuid, null, $detalhe->toArray());

            $pipeline = $this->repository->findByUuidWithDetailsOrFail($pipeline->uuid);
            $pipeline->loadMissing('logs.usuario');

            return $pipeline->produtos->firstWhere('uuid', $produto->uuid);
        });

        return [
            'data' => $this->formatPipelineShowProduto($pipeline, $produto),
        ];
    }

    private function assertCanManageProdutos($pipeline): void
    {
        if ((int) $pipeline->funil !== 2) {
            throw new DomainException('Os produtos da proposta so podem ser gerenciados no funil 2.');
        }
    }

    private function assertForeignKeys(string $pipelineUuid, array $data): void
    {
        if (!$this->repository->produtoServicoAtivoExists($data['produto_servicos_uuid'])) {
            throw new DomainException('O produto/servico informado nao foi encontrado ou esta inativo.');
        }

        if ($this->repository->pipelineHasProdutoServico($pipelineUuid, $data['produto_servicos_uuid'])) {
            throw new DomainException('Nao e permitido repetir o mesmo produto/servico na pipeline.');
        }

        if (!$this->repository->planoPagamentoAtivoExists($data['plano_pagamento_uuid'])) {
            throw new DomainException('O plano de pagamento informado nao foi encontrado ou esta inativo.');
        }

        if (!$this->repository->tipoFaturamentoAtivoExists($data['tipo_faturamento_uuid'])) {
            throw new DomainException('O tipo de faturamento informado nao foi encontrado ou esta inativo.');
        }

        $this->parametroFaturaFinanceiroValidator->validate($data);
    }
}
