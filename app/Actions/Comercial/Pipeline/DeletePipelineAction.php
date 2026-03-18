<?php

namespace App\Actions\Comercial\Pipeline;

use App\Actions\Comercial\Pipeline\Concerns\ResolvesAuthenticatedUser;
use App\Repositories\Comercial\PipelineRepository;
use App\Services\Comercial\PipelineAuditLogger;
use Illuminate\Support\Facades\DB;

class DeletePipelineAction
{
    use ResolvesAuthenticatedUser;

    public function __construct(
        private readonly PipelineRepository $repository,
        private readonly PipelineAuditLogger $auditLogger
    ) {
    }

    public function execute(string $uuid): void
    {
        $this->authenticatedUser();

        DB::transaction(function () use ($uuid) {
            $pipeline = $this->repository->findByUuidOrFail($uuid);
            $deletedChildren = $this->repository->softDeleteProdutos($pipeline);

            foreach ($deletedChildren['detalhes'] as $detalhe) {
                $this->auditLogger->log(
                    $pipeline->uuid,
                    'delete',
                    'pipeline_produto_detalhe',
                    $detalhe->uuid,
                    $detalhe->toArray(),
                    null
                );
            }

            foreach ($deletedChildren['produtos'] as $produto) {
                $this->auditLogger->log(
                    $pipeline->uuid,
                    'delete',
                    'pipeline_produto',
                    $produto->uuid,
                    $produto->toArray(),
                    null
                );
            }

            $this->auditLogger->log(
                $pipeline->uuid,
                'delete',
                'pipeline',
                $pipeline->uuid,
                $pipeline->toArray(),
                null
            );

            $this->repository->delete($pipeline);
        });
    }
}
