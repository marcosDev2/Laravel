<?php

namespace App\Services\Lancamento\Ciot\Contracts;

use App\DTOs\Lancamento\Ciot\CiotAuthContext;
use App\DTOs\Lancamento\Ciot\CiotRequestData;

interface AnttGatewayInterface
{
    public function validateTransportador(CiotRequestData $data, CiotAuthContext $context): void;

    public function validateFrota(CiotRequestData $data, CiotAuthContext $context): void;
}
