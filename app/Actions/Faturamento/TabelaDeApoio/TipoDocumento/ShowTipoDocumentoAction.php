<?php

namespace App\Actions\Faturamento\TabelaDeApoio\TipoDocumento;

use App\Repositories\Faturamento\TipoDocumentoRepository;

class ShowTipoDocumentoAction
{
    public function __construct(private readonly TipoDocumentoRepository $repository)
    {
    }

    public function execute(string $uuid): array
    {
        $tipoDocumento = $this->repository->findByUuidOrFail($uuid);

        return ['data' => $tipoDocumento];
    }
}
