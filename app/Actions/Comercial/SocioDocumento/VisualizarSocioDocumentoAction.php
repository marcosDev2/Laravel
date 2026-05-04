<?php

namespace App\Actions\Comercial\SocioDocumento;

use App\Actions\Comercial\SocioDocumento\Concerns\ResolvesSocioDocumentoDownloadName;
use App\Repositories\Comercial\SocioDocumentoRepository;
use App\Services\Arquivos\ArquivoStorageService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VisualizarSocioDocumentoAction
{
    use ResolvesSocioDocumentoDownloadName;

    public function __construct(
        private readonly SocioDocumentoRepository $repository,
        private readonly ArquivoStorageService $arquivoStorageService
    ) {
    }

    public function execute(string $socioUuid, string $documentoUuid): StreamedResponse
    {
        $documento = $this->repository->findActiveBySocioPessoaUuidAndDocumentoUuidOrFail($socioUuid, $documentoUuid);
        $disk = $documento->disk ?: (string) config('filesystems.default');

        return $this->arquivoStorageService->streamInline(
            $disk,
            (string) $documento->pasta,
            $this->resolveDownloadName($documento)
        );
    }
}
