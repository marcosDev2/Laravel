<?php

namespace App\Services\Lancamento;

use App\Repositories\Faturamento\TipoDocumentoLiberadoRepository;
use App\Repositories\Lancamento\LancamentoItemRepository;

class LancamentoItemLiberadoService
{
    public function __construct(
        private readonly TipoDocumentoLiberadoRepository $tipoDocumentoLiberadoRepository,
        private readonly LancamentoItemRepository $lancamentoItemRepository,
    ) {
    }

    public function isLiberado(?string $tipoDocumentoUuid): bool
    {
        if (! is_string($tipoDocumentoUuid) || trim($tipoDocumentoUuid) === '') {
            return false;
        }

        return $this->tipoDocumentoLiberadoRepository->existsByTipoDocumentoUuid($tipoDocumentoUuid);
    }

    /**
     * @param  array<int, ?string>  $tipoDocumentoUuids
     */
    public function syncTiposDocumento(array $tipoDocumentoUuids): void
    {
        foreach (array_values(array_unique($tipoDocumentoUuids)) as $tipoDocumentoUuid) {
            if (! is_string($tipoDocumentoUuid) || trim($tipoDocumentoUuid) === '') {
                continue;
            }

            $this->lancamentoItemRepository->updateLiberadoByTipoDocumentoUuid(
                $tipoDocumentoUuid,
                $this->isLiberado($tipoDocumentoUuid)
            );
        }
    }
}
