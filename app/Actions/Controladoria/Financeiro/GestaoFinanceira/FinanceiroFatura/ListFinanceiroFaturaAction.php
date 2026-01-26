<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;


class ListFinanceiroFaturaAction
{
    public function execute(array $params = [])
    {
        $perPage = $params['per_page'] ?? 15;
        return FinanceiroFatura::with(['anotacoes', 'anexos'])->paginate($perPage);
    }
}
