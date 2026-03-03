<?php

namespace App\Actions\Faturamento\TabelaDeApoio\TipoDocumento;

use App\Repositories\Faturamento\TipoDocumentoRepository;

class CreateTipoDocumentoAction
{
    public function __construct(private readonly TipoDocumentoRepository $repository)
    {
    }

    public function execute(array $data): array
    {
        $tipoDocumento = $this->repository->create($data);

        return ['data' => $tipoDocumento];
    }
}
