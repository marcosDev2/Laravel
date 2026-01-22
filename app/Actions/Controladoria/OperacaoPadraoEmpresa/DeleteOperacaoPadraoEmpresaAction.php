<?php

namespace App\Actions\Controladoria\OperacaoPadraoEmpresa;

use App\Services\Controladoria\OperacaoPadraoEmpresaService;

class DeleteOperacaoPadraoEmpresaAction
{
    public function __construct(private OperacaoPadraoEmpresaService $service)
    {
    }

    public function execute(string $pivotUuid): void
    {
        $this->service->deleteByPivotUuid($pivotUuid);
    }
}
