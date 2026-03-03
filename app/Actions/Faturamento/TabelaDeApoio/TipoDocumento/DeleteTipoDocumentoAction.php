<?php

namespace App\Actions\Faturamento\TabelaDeApoio\TipoDocumento;

use App\Repositories\Faturamento\TipoDocumentoRepository;

class DeleteTipoDocumentoAction
{
    public function __construct(private readonly TipoDocumentoRepository $repository)
    {
    }

    public function execute(string $uuid): void
    {
        $tipoDocumento = $this->repository->findByUuidOrFail($uuid);
        $this->repository->delete($tipoDocumento);
    }
}
