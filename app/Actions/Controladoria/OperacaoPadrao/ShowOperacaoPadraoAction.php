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
                    return [
                        'uuid' => $pivot->uuid,
                        'empresa_uuid' => $pivot->empresa?->uuid,
                        'empresa_nome' => $pivot->empresa?->pessoa?->nome,
                        'historico_uuid' => $pivot->historico?->uuid,
                        'historico_conta_debito_id' => $pivot->historico_conta_debito_id,
                        'historico_conta_credito_id' => $pivot->historico_conta_credito_id,
                        'centro_de_custo_uuid' => $pivot->centroDeCusto?->uuid,
                        'ativo' => (bool) $pivot->ativo,
                    ];
                })->all(),
            ],
        ];
    }
}
