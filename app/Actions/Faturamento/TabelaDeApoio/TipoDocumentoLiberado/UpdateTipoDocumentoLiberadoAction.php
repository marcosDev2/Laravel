<?php

namespace App\Actions\Faturamento\TabelaDeApoio\TipoDocumentoLiberado;

use App\Repositories\Faturamento\TipoDocumentoLiberadoRepository;
use App\Services\Lancamento\LancamentoItemLiberadoService;
use Illuminate\Support\Facades\DB;

class UpdateTipoDocumentoLiberadoAction
{
    public function __construct(
        private readonly TipoDocumentoLiberadoRepository $repository,
        private readonly LancamentoItemLiberadoService $lancamentoItemLiberadoService,
    ) {
    }

    public function execute(string $uuid, array $data): array
    {
        $tipoDocumentoLiberado = $this->repository->findByUuidOrFail($uuid);

        $updated = DB::transaction(function () use ($tipoDocumentoLiberado, $data) {
            $tipoDocumentoUuidAnterior = $tipoDocumentoLiberado->tipo_documento_uuid;
            $updated = $this->repository->update($tipoDocumentoLiberado, $data);

            $this->lancamentoItemLiberadoService->syncTiposDocumento([
                $tipoDocumentoUuidAnterior,
                $updated->tipo_documento_uuid,
            ]);

            return $updated;
        });

        return ['data' => $updated];
    }
}
