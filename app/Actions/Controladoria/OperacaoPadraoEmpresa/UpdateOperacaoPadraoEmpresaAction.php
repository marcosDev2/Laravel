<?php

namespace App\Actions\Controladoria\OperacaoPadraoEmpresa;

use App\Services\Controladoria\OperacaoPadraoEmpresaService;

class UpdateOperacaoPadraoEmpresaAction
{
    public function __construct(private OperacaoPadraoEmpresaService $service)
    {
    }

    public function execute(string $pivotUuid, array $payload): array
    {
        return $this->service->updateByPivotUuid($pivotUuid, $payload);
    }
}
