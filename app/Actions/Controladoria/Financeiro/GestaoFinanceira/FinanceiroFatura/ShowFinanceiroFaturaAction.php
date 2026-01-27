<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;


class ShowFinanceiroFaturaAction
{
    public function execute(string $uuid)
    {
        $item = FinanceiroFatura::with([
            'anotacoes',
            'anexos',
            'empresa',
            'pessoa',
            'historico',
            'categoriaFinanceira',
            'centroDeCusto',
            'contaFluxo',
        ])->where('uuid', $uuid)->firstOrFail();

        return [
            'data' => $item,
        ];
    }
}
