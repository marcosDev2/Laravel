<?php

namespace App\Actions\Faturamento\TabelaDeApoio\TipoDocumentoLiberado;

use App\Repositories\Faturamento\TipoDocumentoLiberadoRepository;
use App\Services\Lancamento\LancamentoItemLiberadoService;
use Illuminate\Support\Facades\DB;

class DeleteTipoDocumentoLiberadoAction
{
    public function __construct(
        private readonly TipoDocumentoLiberadoRepository $repository,
        private readonly LancamentoItemLiberadoService $lancamentoItemLiberadoService,
    ) {
    }

    public function execute(string $uuid): void
    {
        $tipoDocumentoLiberado = $this->repository->findByUuidOrFail($uuid);

        DB::transaction(function () use ($tipoDocumentoLiberado): void {
            $tipoDocumentoUuid = $tipoDocumentoLiberado->tipo_documento_uuid;

            $this->repository->delete($tipoDocumentoLiberado);
            $this->lancamentoItemLiberadoService->syncTiposDocumento([$tipoDocumentoUuid]);
        });
    }
}
