<?php

namespace App\Actions\Comercial\Pipeline;

use App\Repositories\Comercial\PipelineRepository;
use App\Services\Arquivos\ArquivoStorageService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadPipelineAnaliseCreditoAnexoAction
{
    public function __construct(
        private readonly PipelineRepository $repository,
        private readonly ArquivoStorageService $arquivoStorageService
    ) {
    }

    public function execute(string $pipelineUuid, string $anexoUuid): StreamedResponse
    {
        $anexo = $this->repository->findAnaliseCreditoAnexoForPipelineOrFail($pipelineUuid, $anexoUuid);

        return $this->arquivoStorageService->streamDownload(
            (string) config('filesystems.default'),
            (string) $anexo->pasta,
            basename((string) $anexo->pasta) ?: 'anexo'
        );
    }
}
