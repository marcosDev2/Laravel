<?php

namespace App\Actions\Lancamento\Validators;

use App\Actions\Lancamento\DTOs\ConsumoLancamentoData;

class ValidarConsumoLancamentoPadraoAction
{
    public function execute(ConsumoLancamentoData $data): ConsumoLancamentoData
    {
        return $data;
    }
}
