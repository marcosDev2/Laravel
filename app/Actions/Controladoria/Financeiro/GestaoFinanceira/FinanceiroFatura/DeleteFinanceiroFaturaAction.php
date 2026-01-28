<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;


class DeleteFinanceiroFaturaAction
{
    public function __construct(private readonly FinanceiroFaturaRepository $financeiroFaturaRepository)
    {
    }

    public function execute(int|string $identifier): bool
    {
        $fatura = $this->financeiroFaturaRepository->findByIdOrUuidOrFail($identifier);
        $this->financeiroFaturaRepository->delete($fatura);

        return true;
    }
}
