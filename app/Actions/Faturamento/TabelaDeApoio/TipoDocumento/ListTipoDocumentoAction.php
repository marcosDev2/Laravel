<?php

namespace App\Actions\Faturamento\TabelaDeApoio\TipoDocumento;

use App\Repositories\Faturamento\TipoDocumentoRepository;
use Illuminate\Pagination\LengthAwarePaginator;

class ListTipoDocumentoAction
{
    public function __construct(private readonly TipoDocumentoRepository $repository)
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
