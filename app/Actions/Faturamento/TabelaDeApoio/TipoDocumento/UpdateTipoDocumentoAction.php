<?php

namespace App\Actions\Faturamento\TabelaDeApoio\TipoDocumento;

use App\Repositories\Faturamento\TipoDocumentoRepository;

class UpdateTipoDocumentoAction
{
    public function __construct(private readonly TipoDocumentoRepository $repository)
    {
    }

    public function execute(string $uuid, array $data): array
    {
        $tipoDocumento = $this->repository->findByUuidOrFail($uuid);
        $this->repository->update($tipoDocumento, $data);

        return ['data' => $tipoDocumento->fresh()];
    }
}
