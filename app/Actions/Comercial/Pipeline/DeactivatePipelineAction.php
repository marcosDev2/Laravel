<?php

namespace App\Actions\Comercial\Pipeline;

use App\Actions\Comercial\Pipeline\Concerns\FormatsPipeline;
use App\Actions\Comercial\Pipeline\Concerns\ResolvesAuthenticatedUser;
use App\Repositories\Comercial\PipelineRepository;
use App\Services\Comercial\PipelineAuditLogger;
use Illuminate\Support\Facades\DB;

class DeactivatePipelineAction
{
    use FormatsPipeline;
    use ResolvesAuthenticatedUser;

    public function __construct(
        private readonly PipelineRepository $repository,
        private readonly PipelineAuditLogger $auditLogger
    ) {
    }

    public function execute(string $uuid): array
    {
        $this->authenticatedUser();

        $pipeline = $this->repository->findByUuidOrFail($uuid);
        if (!$pipeline->ativo) {
            return [
                'data' => $this->formatPipelineDetail($this->repository->findByUuidWithDetailsOrFail($uuid)),
            ];
        }

        $pipeline = DB::transaction(function () use ($pipeline) {
            $before = $pipeline->toArray();
            $pipeline = $this->repository->update($pipeline, ['ativo' => false]);

            $this->auditLogger->log(
                $pipeline->uuid,
                'update',
                'pipeline',
                $pipeline->uuid,
                $before,
                $pipeline->toArray()
            );

            return $this->repository->findByUuidWithDetailsOrFail($pipeline->uuid);
        });

        return [
            'data' => $this->formatPipelineDetail($pipeline),
        ];
    }
}
