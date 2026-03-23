<?php

namespace App\Actions\Comercial\Pipeline\DocumentoTipo;

use App\Repositories\Comercial\PipelineDocumentoTipoRepository;

class ShowPipelineDocumentoTipoAction
{
    public function __construct(private readonly PipelineDocumentoTipoRepository $repository)
    {
    }

    public function execute(string $uuid): array
    {
        return [
            'data' => $this->repository->findByUuidOrFail($uuid),
        ];
    }
}
