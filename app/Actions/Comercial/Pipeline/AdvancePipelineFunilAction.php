<?php

namespace App\Actions\Comercial\Pipeline;

use App\Actions\Comercial\Pipeline\Concerns\FormatsPipeline;
use App\Actions\Comercial\Pipeline\Concerns\ResolvesAuthenticatedUser;
use App\Repositories\Comercial\PipelineRepository;
use App\Services\Comercial\PipelineAuditLogger;
use DomainException;
use Illuminate\Support\Facades\DB;

class AdvancePipelineFunilAction
{
    use FormatsPipeline;
    use ResolvesAuthenticatedUser;

    public function __construct(
        private readonly PipelineRepository $repository,
        private readonly PipelineAuditLogger $auditLogger
    ) {
    }

    public function execute(string $uuid, int $novoFunil): array
    {
        $this->authenticatedUser();

        $pipeline = $this->repository->findByUuidOrFail($uuid);
        $funilAtual = (int) $pipeline->funil;

        if ($novoFunil !== $funilAtual + 1) {
            throw new DomainException('A pipeline so pode avancar para o proximo funil.');
        }

        if ($funilAtual === 4 && $novoFunil === 5 && !$this->repository->pipelineHasApprovedParecer($pipeline)) {
            throw new DomainException('A pipeline so pode avancar para contrato com parecer APROVADO.');
        }

        $pipeline = DB::transaction(function () use ($pipeline, $novoFunil) {
            $before = $pipeline->toArray();
            $pipeline = $this->repository->update($pipeline, ['funil' => $novoFunil]);
            $this->repository->createTransacaoFunil($pipeline, $novoFunil);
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
