<?php

namespace App\Actions\Faturamento\TabelaDeApoio\TipoDocumentoLiberado;

use App\Repositories\Faturamento\TipoDocumentoLiberadoRepository;
use App\Services\Lancamento\LancamentoItemLiberadoService;
use Illuminate\Support\Facades\DB;

class CreateTipoDocumentoLiberadoAction
{
    public function __construct(
        private readonly TipoDocumentoLiberadoRepository $repository,
        private readonly LancamentoItemLiberadoService $lancamentoItemLiberadoService,
    ) {
    }

    public function execute(array $data): array
    {
        $tipoDocumentoLiberado = DB::transaction(function () use ($data) {
            $tipoDocumentoLiberado = $this->repository->create($data);

            $this->lancamentoItemLiberadoService->syncTiposDocumento([
                $tipoDocumentoLiberado->tipo_documento_uuid,
            ]);

            return $tipoDocumentoLiberado;
        });

        return ['data' => $tipoDocumentoLiberado];
    }
}
