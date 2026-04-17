<?php

namespace App\Actions\Controladoria\OperacaoPadraoEmpresa;

use App\Services\Controladoria\OperacaoPadraoEmpresaService;

class ReplicarOperacaoPadraoEmpresaAction
{
    public function __construct(private OperacaoPadraoEmpresaService $service)
    {
    }

    public function execute(array $payload): array
    {
        return [
            'data' => $this->service->replicateFromEmpresaBase(
                $payload['uuid_pessoa_base'],
                $payload['uuid_pessoa_destino']
            ),
        ];
    }
}
