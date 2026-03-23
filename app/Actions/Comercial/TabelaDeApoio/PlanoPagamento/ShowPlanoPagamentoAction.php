<?php

namespace App\Actions\Comercial\TabelaDeApoio\PlanoPagamento;

use App\Repositories\Comercial\PlanoPagamentoRepository;

class ShowPlanoPagamentoAction
{
    public function __construct(private readonly PlanoPagamentoRepository $repository)
    {
    }

    public function execute(string $uuid): array
    {
        return ['data' => $this->repository->findByUuidOrFail($uuid)];
    }
}
