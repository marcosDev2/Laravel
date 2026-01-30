<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\StatusFaturaPersonalizado;

use App\Repositories\Controladoria\Financeiro\StatusFaturaPersonalizadoRepository;
use Illuminate\Pagination\LengthAwarePaginator;

class ListStatusFaturaPersonalizadoAction
{
    public function __construct(private readonly StatusFaturaPersonalizadoRepository $repository)
    {
    }

    public function execute(array $params = []): array
    {
        $perPage = (int) ($params['per_page'] ?? 15);
        $paginator = $this->repository->paginate($perPage);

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
