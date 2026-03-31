<?php

namespace App\Actions\Lancamento\Produtos\Frete;

use App\Actions\Lancamento\Contratos\ConsomeLancamentoProdutoInterface;
use App\Actions\Lancamento\DTOs\ConsumoLancamentoData;
use RuntimeException;

class ConsumirLancamentoFreteAction implements ConsomeLancamentoProdutoInterface
{
    public function execute(ConsumoLancamentoData $data): array
    {
        throw new RuntimeException('Fluxo de consumo de frete ainda nao implementado.');
    }
}
