<?php

namespace App\Actions\Comercial\TabelaDeApoio\ConsultorVenda;

use App\Repositories\Comercial\ConsultorVendaRepository;
use Illuminate\Pagination\LengthAwarePaginator;

class ListConsultorVendaAction
{
    public function __construct(private readonly ConsultorVendaRepository $repository)
    {
    }

    public function execute(array $params = []): LengthAwarePaginator
    {
        $perPage = (int) ($params['per_page'] ?? 15);
        return $this->repository->paginate($params, $perPage);
    }
}
