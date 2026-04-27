<?php

namespace App\Actions\Comercial\Pipeline;

use App\Actions\Comercial\Pipeline\Concerns\FormatsPipeline;
use App\Actions\Comercial\Pipeline\Concerns\ResolvesAuthenticatedUser;
use App\Repositories\Comercial\PipelineRepository;
use App\Repositories\Faturamento\ParametroFaturaRepository;
use App\Services\Comercial\PipelineAuditLogger;
use DomainException;
use Illuminate\Support\Facades\DB;

class CreatePipelineEmissaoDiretaAction
{
    use FormatsPipeline;
    use ResolvesAuthenticatedUser;

    private const ANOTACAO_PADRAO = 'Criado por emissao direta pulando o ciclo da pipeline.';

    public function __construct(
        private readonly PipelineRepository $repository,
        private readonly ParametroFaturaRepository $parametroFaturaRepository,
        private readonly PipelineAuditLogger $auditLogger
    ) {
    }

    public function execute(array $data): array
    {
        $user = $this->authenticatedUser();

        $this->assertForeignKeys($data);
        $this->assertPropostas($data['pessoa_uuid'], $data['propostas']);

        $pipeline = DB::transaction(function () use ($data, $user) {
            $pipeline = $this->repository->create([
                'canal_origem_uuid' => $data['canal_origem_uuid'],
                'pessoa_uuid' => $data['pessoa_uuid'],
                'consultor_venda_uuid' => $data['consultor_venda_uuid'],
                'nome_contato' => $data['nome_contato'] ?? '',
                'funil' => 6,
                'ativo' => true,
                'visualizada' => false,
            ]);
            $pipeline->loadMissing('pessoa');

            $this->repository->createTransacaoFunil($pipeline, 6);
            $this->auditLogger->log($pipeline->uuid, 'create', 'pipeline', $pipeline->uuid, null, $pipeline->toArray());

            $anotacao = $this->repository->createAnotacao($pipeline, [
                'nota' => self::ANOTACAO_PADRAO,
                'funil' => 6,
                'usuario_uuid' => $user->uuid,
            ]);
            $this->auditLogger->log($pipeline->uuid, 'create', 'anotacoes', $anotacao->uuid, null, $anotacao->toArray());

            foreach ($data['propostas'] as $proposta) {
                $produto = $this->repository->createPipelineProduto($pipeline, [
                    'produto_servicos_uuid' => $proposta['produto_servicos_uuid'],
                ]);

                $detalhe = $this->repository->createPipelineProdutoDetalhe($produto, [
                    'tipo_faturamento_uuid' => $proposta['tipo_faturamento_uuid'],
                    'taxa' => $proposta['taxa'],
                    'taxa_pagamento_agencia' => $pipeline->pessoa?->transportadora
                        ? ($proposta['taxa_pagamento_agencia'] ?? null)
                        : null,
                ]);

                $this->auditLogger->log($pipeline->uuid, 'create', 'pipeline_produto', $produto->uuid, null, $produto->toArray());
                $this->auditLogger->log($pipeline->uuid, 'create', 'pipeline_produto_detalhe', $detalhe->uuid, null, $detalhe->toArray());

                $this->parametroFaturaRepository->replaceActiveForPessoaProduto([
                    'pessoa_uuid' => $pipeline->pessoa_uuid,
                    'produto_servicos_uuid' => $produto->produto_servicos_uuid,
                    'tipo_faturamento_uuid' => $detalhe->tipo_faturamento_uuid,
                    'taxa' => $detalhe->taxa,
                    'taxa_pagamento_agencia' => $detalhe->taxa_pagamento_agencia,
                ]);
            }

            return $this->repository->findByUuidWithDetailsOrFail($pipeline->uuid);
        });

        return [
            'data' => $this->formatPipelineDetail($pipeline),
        ];
    }

    private function assertForeignKeys(array $data): void
    {
        if (!$this->repository->canalOrigemAtivoExists($data['canal_origem_uuid'])) {
            throw new DomainException('O canal de origem informado nao foi encontrado ou esta inativo.');
        }

        if (!$this->repository->consultorVendaAtivoExists($data['consultor_venda_uuid'])) {
            throw new DomainException('O consultor de venda informado nao foi encontrado ou esta inativo.');
        }

        if (!$this->repository->pessoaElegivelExists($data['pessoa_uuid'])) {
            throw new DomainException('A pessoa informada precisa estar ativa e ser posto ou transportadora.');
        }
    }

    private function assertPropostas(string $pessoaUuid, array $propostas): void
    {
        $pessoa = $this->repository->findPessoaOrFail($pessoaUuid);
        $taxaPagamentoAgenciaObrigatoria = (bool) $pessoa->transportadora;
        $produtoUuids = [];

        foreach ($propostas as $proposta) {
            if (isset($produtoUuids[$proposta['produto_servicos_uuid']])) {
                throw new DomainException('Nao e permitido repetir o mesmo produto/servico nas propostas.');
            }

            $produtoUuids[$proposta['produto_servicos_uuid']] = true;

            if (!$this->repository->produtoServicoAtivoExists($proposta['produto_servicos_uuid'])) {
                throw new DomainException('O produto/servico informado nao foi encontrado ou esta inativo.');
            }

            if (!$this->repository->tipoFaturamentoAtivoExists($proposta['tipo_faturamento_uuid'])) {
                throw new DomainException('O tipo de faturamento informado nao foi encontrado ou esta inativo.');
            }

            if (!$this->repository->tipoFaturamentoAtivoHasPlanoConfiguradoEmTodosDias($proposta['tipo_faturamento_uuid'])) {
                throw new DomainException(
                    'O tipo de faturamento informado nao possui plano de pagamento configurado em todos os dias.'
                );
            }

            if ($taxaPagamentoAgenciaObrigatoria && ($proposta['taxa_pagamento_agencia'] ?? null) === null) {
                throw new DomainException(
                    'A taxa de pagamento da agencia e obrigatoria para pipelines de transportadora.'
                );
            }
        }
    }
}
