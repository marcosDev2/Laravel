<?php

namespace App\Actions\Comercial\Pipeline;

use App\Actions\Comercial\Pipeline\Concerns\FormatsPipeline;
use App\Repositories\Comercial\PipelineDocumentoTipoRepository;
use App\Repositories\Comercial\PipelineRepository;

class ListPipelineDocumentosAction
{
    use FormatsPipeline;

    public function __construct(
        private readonly PipelineRepository $repository,
        private readonly PipelineDocumentoTipoRepository $documentoTipoRepository
    ) {
    }

    public function execute(string $uuid): array
    {
        $pipeline = $this->repository->findByUuidWithDetailsOrFail($uuid);
        $pipeline->setRelation(
            'documentoTiposCatalogo',
            $this->documentoTipoRepository->listApplicableForPipeline($pipeline)
        );

        return [
            'data' => $this->formatPipelineDocumentos($pipeline),
        ];
    }
}
