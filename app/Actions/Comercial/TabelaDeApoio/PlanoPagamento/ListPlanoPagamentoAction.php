<?php

namespace App\Actions\Comercial\TabelaDeApoio\PlanoPagamento;

use App\Repositories\Comercial\PlanoPagamentoRepository;
use Illuminate\Pagination\LengthAwarePaginator;

class ListPlanoPagamentoAction
{
    public function __construct(private readonly PlanoPagamentoRepository $repository)
    {
    }

    public function execute(array $params = []): LengthAwarePaginator
    {
        $perPage = (int) ($params['per_page'] ?? 15);
        return $this->repository->paginate($params, $perPage);
    }
}
