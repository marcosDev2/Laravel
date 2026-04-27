<?php

namespace App\Actions\Controladoria\ParametroPorEmpresa;

use App\Repositories\Controladoria\ParametroPorEmpresaRepository;
use Illuminate\Pagination\LengthAwarePaginator;

class ListParametroPorEmpresaAction
{
    public function __construct(private ParametroPorEmpresaRepository $repo)
    {
    }

    public function execute(int $perPage = 15, ?string $uuidPessoa = null): LengthAwarePaginator
    {
        return $this->repo->paginate($perPage, $uuidPessoa);
    }
}
