<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;


class DeleteFinanceiroFaturaAction
{
    public function __construct(private readonly FinanceiroFaturaRepository $financeiroFaturaRepository)
    {
    }

    public function execute(string $uuid): bool
    {
        $fatura = $this->financeiroFaturaRepository->findByUuidOrFail($uuid);
        $this->financeiroFaturaRepository->delete($fatura);

        return true;
    }
}
