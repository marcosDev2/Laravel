<?php

namespace App\Actions\Controladoria\Contabilidade\GestaoContabil;

use App\Services\Controladoria\Contabilidade\GestaoContabil\LancamentoService;

class DeleteLancamentoAction
{
    public function __construct(private LancamentoService $service)
    {
    }

    public function execute(string $uuid): void
    {
        $this->service->deleteLancamento($uuid);
    }
}
