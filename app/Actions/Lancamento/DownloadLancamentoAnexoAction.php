<?php

namespace App\Actions\Lancamento;

use App\Services\Arquivos\ArquivoStorageService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadLancamentoAnexoAction
{
    public function __construct(
        private readonly ResolveLancamentoAnexoFileAction $resolveAction,
        private readonly ArquivoStorageService $arquivoStorageService,
    ) {
    }

    public function execute(string $uuid, string $anexoUuid): StreamedResponse
    {
        $file = $this->resolveAction->execute($uuid, $anexoUuid);

        return $this->arquivoStorageService->streamDownload(
            $file['disk'],
            $file['path'],
            $file['download_name'],
        );
    }
}
