<?php

namespace App\Actions\Lancamento\Contratos;

use App\Actions\Lancamento\DTOs\ConsumoLancamentoData;

interface ConsomeLancamentoProdutoInterface
{
    public function execute(ConsumoLancamentoData $data): array;
}
