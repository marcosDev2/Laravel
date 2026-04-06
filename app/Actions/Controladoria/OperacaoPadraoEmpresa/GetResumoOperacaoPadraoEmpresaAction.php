<?php

namespace App\Actions\Controladoria\OperacaoPadraoEmpresa;

use App\Services\Controladoria\OperacaoPadraoEmpresaService;

class GetResumoOperacaoPadraoEmpresaAction
{
    public function __construct(private OperacaoPadraoEmpresaService $service)
    {
    }

    public function execute(string $uuidPessoa): array
    {
        return ['data' => $this->service->getResumoByEmpresaUuid($uuidPessoa)];
    }
}
