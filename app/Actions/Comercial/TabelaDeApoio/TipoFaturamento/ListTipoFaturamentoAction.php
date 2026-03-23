<?php

namespace App\Actions\Comercial\TabelaDeApoio\TipoFaturamento;

use App\Actions\Comercial\TabelaDeApoio\TipoFaturamento\Concerns\FormatsTipoFaturamento;
use App\Repositories\Comercial\TipoFaturamentoRepository;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ListTipoFaturamentoAction
{
    use FormatsTipoFaturamento;

    public function __construct(private readonly TipoFaturamentoRepository $repository)
    {
    }

    public function execute(array $params = []): LengthAwarePaginator
    {
        $perPage = (int) ($params['per_page'] ?? 15);
        $paginator = $this->repository->paginate($params, $perPage);
        $paginator->setCollection(new Collection($this->formatTipoFaturamentoCollection($paginator->items())));

        return $paginator;
    }
}
