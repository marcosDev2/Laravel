<?php

namespace App\Actions\Lancamento\Anexos;

use App\Services\Arquivos\ArquivoStorageService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PreviewLancamentoAnexoAction
{
    public function __construct(
        private readonly ResolveLancamentoAnexoFileAction $resolveAction,
        private readonly ArquivoStorageService $arquivoStorageService,
    ) {
    }

    public function execute(string $lancamentoItemUuid, string $anexoUuid): StreamedResponse|BinaryFileResponse
    {
        $file = $this->resolveAction->execute($lancamentoItemUuid, $anexoUuid);
        $headers = [];

        if (is_string($file['mime_type']) && $file['mime_type'] !== '') {
            $headers['Content-Type'] = $file['mime_type'];
        }

        $headers['Content-Disposition'] = sprintf('inline; filename="%s"', $file['download_name']);

        return $this->arquivoStorageService->response(
            $file['disk'],
            $file['path'],
            $file['download_name'],
            $headers,
        );
    }
}
