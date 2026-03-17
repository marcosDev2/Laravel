<?php

namespace App\Actions\Comercial\TabelaDeApoio\PlanoPagamento;

use App\Repositories\Comercial\PlanoPagamentoRepository;
use Illuminate\Pagination\LengthAwarePaginator;

class ListPlanoPagamentoAction
{
    public function __construct(private readonly PlanoPagamentoRepository $repository)
    {
    }

    public function execute(array $params = []): array
    {
        $perPage = (int) ($params['per_page'] ?? 15);
        $paginator = $this->repository->paginate($params, $perPage);

        return [
            'data' => $paginator->items(),
            'meta' => $this->meta($paginator),
        ];
    }

    private function meta(LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'from' => $paginator->firstItem(),
            'last_page' => $paginator->lastPage(),
            'path' => $paginator->path(),
            'per_page' => $paginator->perPage(),
            'to' => $paginator->lastItem(),
            'total' => $paginator->total(),
        ];
    }
}
