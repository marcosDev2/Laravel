<?php

namespace App\Actions\Comercial\Pipeline;

use App\Repositories\Comercial\PipelineRepository;
use App\Services\Arquivos\ArquivoStorageService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadPipelineAnotacaoAnexoAction
{
    public function __construct(
        private readonly PipelineRepository $repository,
        private readonly ArquivoStorageService $arquivoStorageService
    ) {
    }

    public function execute(string $pipelineUuid, string $anotacaoUuid, string $anexoUuid): StreamedResponse
    {
        $anexo = $this->repository->findAnotacaoAnexoForPipelineOrFail($pipelineUuid, $anotacaoUuid, $anexoUuid);
        $downloadName = basename((string) $anexo->pasta) ?: 'anexo';

        return $this->arquivoStorageService->streamDownload(
            (string) config('filesystems.default'),
            (string) $anexo->pasta,
            $downloadName
        );
    }
}
