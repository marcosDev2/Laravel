<?php

namespace App\Actions\Faturamento\Fatura;

use App\Actions\Faturamento\Fatura\Concerns\FormatsFatura;
use App\Repositories\Faturamento\FaturaRepository;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ListFaturaAction
{
    use FormatsFatura;

    public function __construct(private readonly FaturaRepository $repository)
    {
    }

    public function execute(array $filters = []): LengthAwarePaginator
    {
        $paginator = $this->repository->paginate($filters);
        $paginator->setCollection(new Collection($this->formatFaturaCollection($paginator->items())));

        return $paginator;
    }
}
