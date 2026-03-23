<?php

namespace App\Actions\Comercial\Pipeline;

use App\Repositories\Comercial\PipelineRepository;
use App\Services\Arquivos\ArquivoStorageService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadPipelineDocumentoAction
{
    public function __construct(
        private readonly PipelineRepository $repository,
        private readonly ArquivoStorageService $arquivoStorageService
    ) {
    }

    public function execute(string $pipelineUuid, string $documentoUuid): StreamedResponse
    {
        $documento = $this->repository->findPipelineDocumentoForPipelineOrFail($pipelineUuid, $documentoUuid);

        return $this->arquivoStorageService->streamDownload(
            (string) $documento->disk,
            (string) $documento->pasta,
            (string) $documento->nome_original
        );
    }
}
