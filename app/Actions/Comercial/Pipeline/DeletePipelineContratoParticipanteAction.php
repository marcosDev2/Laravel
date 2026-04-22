<?php

namespace App\Actions\Comercial\Pipeline;

use App\Actions\Comercial\Pipeline\Concerns\ResolvesAuthenticatedUser;
use App\Actions\Comercial\Pipeline\Concerns\ValidatesPipelineContratoParticipantesEditable;
use App\Repositories\Comercial\PipelineRepository;
use App\Services\Comercial\PipelineAuditLogger;
use Illuminate\Support\Facades\DB;

class DeletePipelineContratoParticipanteAction
{
    use ResolvesAuthenticatedUser;
    use ValidatesPipelineContratoParticipantesEditable;

    public function __construct(
        private readonly PipelineRepository $repository,
        private readonly PipelineAuditLogger $auditLogger
    ) {
    }

    public function execute(string $pipelineUuid, string $participanteUuid): void
    {
        $this->authenticatedUser();

        $pipeline = $this->repository->findByUuidWithDetailsOrFail($pipelineUuid);
        $this->assertCanEditContratoParticipantes($pipeline);

        DB::transaction(function () use ($pipeline, $participanteUuid): void {
            $participante = $this->repository->findContratoParticipanteForPipelineOrFail($pipeline->uuid, $participanteUuid);

            $this->auditLogger->log(
                $pipeline->uuid,
                'delete',
                'pipeline_contrato_participante',
                $participante->uuid,
                $participante->toArray(),
                null
            );

            $this->repository->deleteContratoParticipante($participante);
        });
    }
}
