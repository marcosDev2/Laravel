<?php

namespace App\Actions\Faturamento\TabelaDeApoio\TipoDocumentoLiberado;

use App\Repositories\Faturamento\TipoDocumentoLiberadoRepository;

class ShowTipoDocumentoLiberadoAction
{
    public function __construct(private readonly TipoDocumentoLiberadoRepository $repository)
    {
    }

    public function execute(string $uuid): array
    {
        $tipoDocumentoLiberado = $this->repository->findByUuidOrFail($uuid);

        return ['data' => $tipoDocumentoLiberado];
    }
}
