<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\StatusFaturaPersonalizado;

use App\Repositories\Controladoria\Financeiro\StatusFaturaPersonalizadoRepository;

class CreateStatusFaturaPersonalizadoAction
{
    public function __construct(private readonly StatusFaturaPersonalizadoRepository $repository)
    {
    }

    public function execute(array $data): array
    {
        $status = $this->repository->create($data);

        return ['data' => $status];
    }
}
