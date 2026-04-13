<?php

namespace App\Services\Lancamento\Ciot;

use App\DTOs\Lancamento\Ciot\CiotAuthContext;
use App\DTOs\Lancamento\Ciot\CiotRequestData;
use App\Services\Lancamento\Ciot\Contracts\LimiteFinanceiroGatewayInterface;

class NullLimiteFinanceiroGateway implements LimiteFinanceiroGatewayInterface
{
    public function validate(CiotRequestData $data, CiotAuthContext $context): void
    {
        // A integração de limite financeiro foi deixada como ponto de extensão.
    }
}
