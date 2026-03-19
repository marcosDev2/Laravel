<?php

namespace App\Actions\Comercial\TabelaDeApoio\ProdutoServico;

use App\Repositories\Comercial\ProdutoServicoRepository;
use Illuminate\Pagination\LengthAwarePaginator;

class ListProdutoServicoAction
{
    public function __construct(private readonly ProdutoServicoRepository $repository)
    {
    }

    public function execute(array $params = []): LengthAwarePaginator
    {
        $perPage = (int) ($params['per_page'] ?? 15);
        return $this->repository->paginate($params, $perPage);
    }
}
