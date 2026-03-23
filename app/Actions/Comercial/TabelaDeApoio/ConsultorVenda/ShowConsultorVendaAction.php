<?php

namespace App\Actions\Comercial\TabelaDeApoio\ConsultorVenda;

use App\Repositories\Comercial\ConsultorVendaRepository;

class ShowConsultorVendaAction
{
    public function __construct(private readonly ConsultorVendaRepository $repository)
    {
    }

    public function execute(string $uuid): array
    {
        return ['data' => $this->repository->findByUuidOrFail($uuid)];
    }
}
