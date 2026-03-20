<?php

namespace App\Actions\Comercial\Pipeline;

use App\Actions\Comercial\Pipeline\Concerns\ResolvesAuthenticatedUser;
use App\Repositories\Comercial\PipelineRepository;
use App\Services\Comercial\PipelineAuditLogger;
use DomainException;
use Illuminate\Support\Facades\DB;

class DeletePipelineDocumentoAction
{
    use ResolvesAuthenticatedUser;

    public function __construct(
        private readonly PipelineRepository $repository,
        private readonly PipelineAuditLogger $auditLogger
    ) {
    }

    public function execute(string $pipelineUuid, string $documentoUuid): void
    {
        $this->authenticatedUser();

        $pipeline = $this->repository->findByUuidOrFail($pipelineUuid);
        if ((int) $pipeline->funil !== 3) {
            throw new DomainException('Os documentos do funil 3 so podem ser gerenciados quando a pipeline estiver em Documentacao.');
        }

        DB::transaction(function () use ($pipeline, $documentoUuid) {
            $documento = $this->repository->findPipelineDocumentoForPipelineOrFail($pipeline->uuid, $documentoUuid);

            $this->auditLogger->log(
                $pipeline->uuid,
                'delete',
                'pipeline_documento',
                $documento->uuid,
                $documento->toArray(),
                null
            );

            $this->repository->deleteDocumento($documento);
        });
    }
}
