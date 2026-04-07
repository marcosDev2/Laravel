<?php

namespace App\Actions\Comercial\TabelaDeApoio\ProdutoServico;

use App\Actions\Comercial\TabelaDeApoio\ProdutoServico\Concerns\FormatsProdutoServico;
use App\Repositories\Comercial\ProdutoServicoRepository;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ListProdutoServicoAction
{
    use FormatsProdutoServico;

    public function __construct(private readonly ProdutoServicoRepository $repository)
    {
    }

    public function execute(array $params = []): LengthAwarePaginator
    {
        $perPage = (int) ($params['per_page'] ?? 15);
        $paginator = $this->repository->paginateForComercial($params, $perPage);
        $paginator->setCollection(new Collection($this->formatProdutoServicoCollection($paginator->items())));

        return $paginator;
    }
}
