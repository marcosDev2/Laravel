<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\StatusFaturaPersonalizado;

use App\Repositories\Controladoria\Financeiro\StatusFaturaPersonalizadoRepository;

class DeleteStatusFaturaPersonalizadoAction
{
    public function __construct(private readonly StatusFaturaPersonalizadoRepository $repository)
    {
    }

    public function execute(string $uuid): void
    {
        $status = $this->repository->findByUuidOrFail($uuid);
        $this->repository->delete($status);
    }
}
