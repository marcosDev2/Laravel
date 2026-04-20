<?php

namespace App\Actions\Comercial\TabelaDeApoio\CategoriaProdutoServico;

use App\Repositories\Comercial\CategoriaProdutoServicoRepository;
use Illuminate\Pagination\LengthAwarePaginator;

class ListCategoriaProdutoServicoAction
{
    public function __construct(private readonly CategoriaProdutoServicoRepository $repository)
    {
    }

    public function execute(array $params = []): LengthAwarePaginator
    {
        $perPage = (int) ($params['per_page'] ?? 15);

        return $this->repository->paginate($params, $perPage);
    }
}
