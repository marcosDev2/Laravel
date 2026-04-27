<?php

namespace App\Actions\Protocolo\Protocolo;

use App\Repositories\Protocolo\ProtocoloRepository;
use Illuminate\Pagination\LengthAwarePaginator;

class ListProtocoloAction
{
    public function __construct(private readonly ProtocoloRepository $repository)
    {
    }

    public function execute(array $params = []): LengthAwarePaginator
    {
        $perPage = (int) ($params['per_page'] ?? 15);

        return $this->repository->paginate($params, $perPage);
    }
}
