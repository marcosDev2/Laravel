<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFaturaAnotacao;
use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;

class ShowFinanceiroFaturaAnotacaoAction
{
    public function __construct(private readonly FinanceiroFaturaRepository $repository)
    {
    }

    public function execute(string $faturaUuid, string $anotacaoUuid): array
    {
        $fatura = $this->repository->findByUuidOrFail($faturaUuid);
        $anotacao = $this->repository->findAnotacaoForFatura($fatura, $anotacaoUuid);

        return [
            'data' => $this->formatAnotacao($anotacao),
        ];
    }

    private function formatAnotacao(FinanceiroFaturaAnotacao $anotacao): array
    {
        return [
            'uuid' => $anotacao->uuid,
            'documento' => $anotacao->documento,
            'data_anotacao' => $anotacao->data_anotacao?->format('Y-m-d'),
            'usuario_anotacao' => $anotacao->usuario_anotacao,
            'anotacao' => $anotacao->anotacao,
            'created_at' => $anotacao->created_at?->toISOString(),
            'updated_at' => $anotacao->updated_at?->toISOString(),
        ];
    }
}
