<?php

namespace App\Services\Lancamento\Ciot\Contracts;

use App\DTOs\Lancamento\Ciot\CiotAuthContext;
use App\DTOs\Lancamento\Ciot\CiotRequestData;

interface LimiteFinanceiroGatewayInterface
{
    public function validate(CiotRequestData $data, CiotAuthContext $context): void;
}
