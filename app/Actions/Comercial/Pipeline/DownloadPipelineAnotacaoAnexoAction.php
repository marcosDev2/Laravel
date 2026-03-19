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
        $downloadName = $anexo->nome_original ?: (basename((string) $anexo->pasta) ?: 'anexo');
        $disk = $anexo->disk ?: (string) config('filesystems.default');

        return $this->arquivoStorageService->streamDownload(
            $disk,
            (string) $anexo->pasta,
            $downloadName
        );
    }
}
