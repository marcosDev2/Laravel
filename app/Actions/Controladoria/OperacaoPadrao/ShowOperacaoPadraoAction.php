<?php

namespace App\Actions\Controladoria\OperacaoPadrao;

use App\Repositories\Controladoria\OperacaoPadraoRepository;
use DomainException;

class ShowOperacaoPadraoAction
{
    public function __construct(private OperacaoPadraoRepository $repo)
    {
    }

    public function execute(string $uuid): array
    {
        $operacao = $this->repo->findByUuid($uuid);
        if (!$operacao) {
            throw new DomainException('Operação padrão não encontrada.');
        }

        $operacao->load('empresas.empresa.pessoa', 'empresas.historico', 'empresas.centroDeCusto');

        return [
            'data' => [
                'uuid' => $operacao->uuid,
                'descricao' => $operacao->descricao,
                'precisa_fluxo' => (bool) $operacao->precisa_fluxo,
                'ativo' => (bool) $operacao->ativo,
                'empresas' => $operacao->empresas->map(function ($pivot) {
                    // Prefer explicit linked `contaFluxo` relation; fall back to checking conta_fluxo flag
                    $contaFluxoNome = $pivot->contaFluxo?->descricao;

                    return [
                        'uuid' => $pivot->uuid,
                        'empresa_uuid' => $pivot->empresa?->uuid,
                        'pessoa_uuid' => $pivot->empresa?->pessoa?->uuid,
                        'empresa_nome' => $pivot->empresa?->pessoa?->nome,
                        'historico_uuid' => $pivot->historico?->uuid,
                        'historico_nome' => $pivot->historico?->descricao,
                        'historico_conta_debito_uuid' => $pivot->historico_conta_debito_uuid,
                        'historico_conta_debito_nome' => $pivot->contaDebito?->descricao,
                        'historico_conta_credito_uuid' => $pivot->historico_conta_credito_uuid,
                        'historico_conta_credito_nome' => $pivot->contaCredito?->descricao,
                        'conta_fluxo_uuid' => $pivot->contaFluxo?->uuid ?? $pivot->conta_fluxo_uuid,
                        'conta_fluxo_nome' => $contaFluxoNome,
                        'centro_de_custo_uuid' => $pivot->centroDeCusto?->uuid,
                        'centro_de_custo_nome' => $pivot->centroDeCusto?->descricao,
                        'ativo' => (bool) $pivot->ativo,
                    ];
                })->all(),
            ],
        ];
    }
}
