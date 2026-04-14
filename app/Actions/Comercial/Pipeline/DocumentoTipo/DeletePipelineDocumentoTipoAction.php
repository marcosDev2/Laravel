<?php

namespace App\Actions\Comercial\Pipeline\DocumentoTipo;

use App\Repositories\Comercial\PipelineDocumentoTipoRepository;
use Illuminate\Support\Facades\DB;

class DeletePipelineDocumentoTipoAction
{
    public function __construct(private readonly PipelineDocumentoTipoRepository $repository)
    {
    }

    public function execute(string $uuid): void
    {
        $tipo = $this->repository->findByUuidOrFail($uuid);

        DB::transaction(function () use ($tipo): void {
            $wasActive = (bool) $tipo->ativo;

            $this->repository->delete($tipo);

            if ($wasActive) {
                $this->repository->compactActiveOrder();
            }
        });
    }
}
