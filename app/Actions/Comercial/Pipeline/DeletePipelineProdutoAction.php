<?php

namespace App\Actions\Comercial\Pipeline;

use App\Actions\Comercial\Pipeline\Concerns\ResolvesAuthenticatedUser;
use App\Repositories\Comercial\PipelineRepository;
use App\Services\Comercial\PipelineAuditLogger;
use DomainException;
use Illuminate\Support\Facades\DB;

class DeletePipelineProdutoAction
{
    use ResolvesAuthenticatedUser;

    public function __construct(
        private readonly PipelineRepository $repository,
        private readonly PipelineAuditLogger $auditLogger
    ) {
    }

    public function execute(string $pipelineUuid, string $produtoUuid): void
    {
        $this->authenticatedUser();

        $pipeline = $this->repository->findByUuidOrFail($pipelineUuid);

        if ((int) $pipeline->funil !== 2) {
            throw new DomainException('Os produtos da proposta so podem ser gerenciados no funil 2.');
        }

        DB::transaction(function () use ($pipeline, $produtoUuid) {
            $produto = $this->repository->findPipelineProdutoForPipelineOrFail($pipeline->uuid, $produtoUuid);

            if ($produto->detalhe) {
                $this->auditLogger->log(
                    $pipeline->uuid,
                    'delete',
                    'pipeline_produto_detalhe',
                    $produto->detalhe->uuid,
                    $produto->detalhe->toArray(),
                    null
                );

                $produto->detalhe->delete();
            }

            $this->auditLogger->log(
                $pipeline->uuid,
                'delete',
                'pipeline_produto',
                $produto->uuid,
                $produto->toArray(),
                null
            );

            $produto->delete();
        });
    }
}
