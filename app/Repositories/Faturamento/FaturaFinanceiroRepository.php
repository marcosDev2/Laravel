<?php

namespace App\Repositories\Faturamento;

use App\Models\Faturamento\FaturaFinanceiro;

class FaturaFinanceiroRepository
{
    public function create(array $attributes): FaturaFinanceiro
    {
        return FaturaFinanceiro::query()->create($attributes);
    }
}
