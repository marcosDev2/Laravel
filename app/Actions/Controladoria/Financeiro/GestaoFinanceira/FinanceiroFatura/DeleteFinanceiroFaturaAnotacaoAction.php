<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;

class DeleteFinanceiroFaturaAnotacaoAction
{
    public function __construct(private readonly FinanceiroFaturaRepository $repository)
    {
    }

    public function execute(string $faturaUuid, string $anotacaoUuid): void
    {
        $fatura = $this->repository->findByUuidOrFail($faturaUuid);
        $anotacao = $this->repository->findAnotacaoForFatura($fatura, $anotacaoUuid);

        $this->repository->deleteAnotacao($anotacao);
    }
}
