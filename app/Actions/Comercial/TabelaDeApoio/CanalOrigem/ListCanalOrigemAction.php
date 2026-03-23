<?php

namespace App\Actions\Comercial\TabelaDeApoio\CanalOrigem;

use App\Repositories\Comercial\CanalOrigemRepository;
use Illuminate\Pagination\LengthAwarePaginator;

class ListCanalOrigemAction
{
    public function __construct(private readonly CanalOrigemRepository $repository)
    {
    }

    public function execute(array $params = []): LengthAwarePaginator
    {
        $perPage = (int) ($params['per_page'] ?? 15);
        return $this->repository->paginate($params, $perPage);
    }
}
