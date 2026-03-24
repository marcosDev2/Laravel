<?php

namespace App\Actions\Shared\Pessoa;

use App\Repositories\Crm\PessoaRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListPessoaAction
{
    public function __construct(private PessoaRepository $repo) {}

    public function execute(array $searchFilters = [], array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->repo->paginate($searchFilters, $filters, $perPage);
    }
}
