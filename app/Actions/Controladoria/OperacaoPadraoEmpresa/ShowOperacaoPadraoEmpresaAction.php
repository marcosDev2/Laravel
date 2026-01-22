<?php

namespace App\Actions\Controladoria\OperacaoPadraoEmpresa;

use App\Services\Controladoria\OperacaoPadraoEmpresaService;
use DomainException;

class ShowOperacaoPadraoEmpresaAction
{
    public function __construct(private OperacaoPadraoEmpresaService $service)
    {
    }

    public function execute(string $operacaoUuid): array
    {
        return ['data' => $this->service->getFirstPivotFormattedByOperacaoUuid($operacaoUuid)];
    }
}
