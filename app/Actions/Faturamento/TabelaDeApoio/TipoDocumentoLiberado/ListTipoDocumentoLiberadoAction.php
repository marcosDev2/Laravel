<?php

namespace App\Actions\Faturamento\TabelaDeApoio\TipoDocumentoLiberado;

use App\Repositories\Faturamento\TipoDocumentoLiberadoRepository;
use Illuminate\Pagination\LengthAwarePaginator;

class ListTipoDocumentoLiberadoAction
{
    public function __construct(private readonly TipoDocumentoLiberadoRepository $repository)
    {
    }

    public function execute(array $params = []): LengthAwarePaginator
    {
        $perPage = (int) ($params['per_page'] ?? 15);

        return $this->repository->paginate($params, $perPage);
    }
}
