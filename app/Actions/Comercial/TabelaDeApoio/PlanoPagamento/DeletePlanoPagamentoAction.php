<?php

namespace App\Actions\Comercial\TabelaDeApoio\PlanoPagamento;

use App\Repositories\Comercial\PlanoPagamentoRepository;
use Illuminate\Support\Facades\DB;

class DeletePlanoPagamentoAction
{
    public function __construct(private readonly PlanoPagamentoRepository $repository)
    {
    }

    public function execute(string $uuid): void
    {
        $planoPagamento = $this->repository->findByUuidOrFail($uuid);

        DB::transaction(fn () => $this->repository->delete($planoPagamento));
    }
}
