<?php

namespace App\Actions\Comercial\TabelaDeApoio\ResponsavelAltaDirecao;

use App\Repositories\Comercial\ResponsavelAltaDirecaoRepository;
use Illuminate\Pagination\LengthAwarePaginator;

class ListResponsavelAltaDirecaoAction
{
    public function __construct(private readonly ResponsavelAltaDirecaoRepository $repository)
    {
    }

    public function execute(array $params = []): LengthAwarePaginator
    {
        $perPage = (int) ($params['per_page'] ?? 15);

        return $this->repository->paginate($params, $perPage);
    }
}
