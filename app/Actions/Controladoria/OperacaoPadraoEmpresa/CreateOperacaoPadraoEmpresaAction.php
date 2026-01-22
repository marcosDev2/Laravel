<?php

namespace App\Actions\Controladoria\OperacaoPadraoEmpresa;

use App\Services\Controladoria\OperacaoPadraoEmpresaService;
use DomainException;

class CreateOperacaoPadraoEmpresaAction
{
    public function __construct(private OperacaoPadraoEmpresaService $service)
    {
    }

    public function execute(string $operacaoUuid, array $payload): array
    {
        return $this->service->createByOperacaoUuid($operacaoUuid, $payload);
    }
}
