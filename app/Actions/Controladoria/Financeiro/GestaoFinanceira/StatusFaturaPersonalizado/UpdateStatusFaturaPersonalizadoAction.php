<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\StatusFaturaPersonalizado;

use App\Repositories\Controladoria\Financeiro\StatusFaturaPersonalizadoRepository;

class UpdateStatusFaturaPersonalizadoAction
{
    public function __construct(private readonly StatusFaturaPersonalizadoRepository $repository)
    {
    }

    public function execute(string $uuid, array $data): array
    {
        $status = $this->repository->findByUuidOrFail($uuid);
        $this->repository->update($status, $data);

        return ['data' => $status->fresh()];
    }
}
