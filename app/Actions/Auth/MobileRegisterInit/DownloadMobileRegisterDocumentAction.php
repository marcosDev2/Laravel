<?php

namespace App\Actions\Auth\MobileRegisterInit;

use App\Actions\Auth\MobileRegisterInit\Concerns\FormatsMobileRegisterDocument;
use App\Repositories\Auth\MobileRegisterRepository;
use App\Services\Arquivos\ArquivoStorageService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadMobileRegisterDocumentAction
{
    use FormatsMobileRegisterDocument;

    public function __construct(
        private readonly MobileRegisterRepository $repository,
        private readonly ArquivoStorageService $arquivoStorageService,
    ) {
    }

    public function executeForProfile(string $profileUuid, string $documentUuid): StreamedResponse
    {
        $document = $this->repository->findDocumentForProfileOrFail($profileUuid, $documentUuid);
        $disk = $document->disk ?: (string) config('filesystems.default');

        return $this->arquivoStorageService->streamDownload(
            $disk,
            (string) $document->path,
            $this->resolveDownloadName($document)
        );
    }
}
