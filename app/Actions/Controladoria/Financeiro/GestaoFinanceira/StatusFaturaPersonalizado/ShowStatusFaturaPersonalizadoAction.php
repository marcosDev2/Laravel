<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\StatusFaturaPersonalizado;

use App\Repositories\Controladoria\Financeiro\StatusFaturaPersonalizadoRepository;

class ShowStatusFaturaPersonalizadoAction
{
    public function __construct(private readonly StatusFaturaPersonalizadoRepository $repository)
    {
    }

    public function execute(string $uuid): array
    {
        $status = $this->repository->findByUuidOrFail($uuid);

        return ['data' => $status];
    }
}
