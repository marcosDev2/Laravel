<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;
use DomainException;


class DeleteFinanceiroFaturaAction
{
    public function __construct(private readonly FinanceiroFaturaRepository $financeiroFaturaRepository)
    {
    }

    public function execute(string $uuid): bool
    {
        $fatura = $this->financeiroFaturaRepository->findByUuidOrFail($uuid);
        $faturaFilha = $this->financeiroFaturaRepository->findFaturaFilhaPorOrigem($fatura)
            ?? $this->financeiroFaturaRepository->findFaturaRemanescenteParcial($fatura);

        if ($faturaFilha !== null) {
            throw new DomainException(sprintf(
                'A fatura pai %s possui fatura remanescente %s. Exclua a fatura filha antes de deletar a fatura pai.',
                $fatura->serial,
                $faturaFilha->serial
            ));
        }

        $this->financeiroFaturaRepository->delete($fatura);

        return true;
    }
}
