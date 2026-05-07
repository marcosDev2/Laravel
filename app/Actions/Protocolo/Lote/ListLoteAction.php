<?php

namespace App\Actions\Protocolo\Lote;

use App\Repositories\Protocolo\ProtocoloRepository;
use Illuminate\Pagination\LengthAwarePaginator;

class ListLoteAction
{
    public function __construct(private readonly ProtocoloRepository $repository)
    {
    }

    public function execute(array $params = []): LengthAwarePaginator
    {
        $perPage = (int) ($params['per_page'] ?? 15);

        return $this->repository->paginateLotes($params, $perPage);
    }
}
