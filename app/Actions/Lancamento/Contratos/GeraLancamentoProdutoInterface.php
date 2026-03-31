<?php

namespace App\Actions\Lancamento\Contratos;

use App\Actions\Lancamento\DTOs\LancamentoData;

interface GeraLancamentoProdutoInterface
{
    public function execute(LancamentoData $data): array;
}
