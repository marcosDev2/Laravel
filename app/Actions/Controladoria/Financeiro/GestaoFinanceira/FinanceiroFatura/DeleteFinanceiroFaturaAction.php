<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;


class DeleteFinanceiroFaturaAction
{
    public function execute($id)
    {
        $fatura = FinanceiroFatura::findOrFail($id);
        $fatura->delete();
        return true;
    }
}
