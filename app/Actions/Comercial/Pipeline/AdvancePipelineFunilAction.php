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

    public function execute(string $uuid, int $novoFunil, bool $skipAuthentication = false): array
    {
        if (!$skipAuthentication) {
            $this->authenticatedUser();
        }

        $pipeline = $this->repository->findByUuidOrFail($uuid);
        if (!$pipeline->ativo) {
            throw new DomainException('A pipeline so pode avancar de funil quando estiver ativa.');
        }

        $funilAtual = (int) $pipeline->funil;

        if ($funilAtual === 4 && $novoFunil === 5) {
            throw new DomainException(
                'O fechamento da analise de credito deve ser feito pela rota de parecer da alta direcao.'
            );
        }

        if ($novoFunil === $funilAtual - 1) {
            if ($funilAtual >= 5) {
                throw new DomainException('A pipeline so pode voltar de funil ate a etapa de Analise de Credito.');
            }
        } elseif ($novoFunil !== $funilAtual + 1) {
            throw new DomainException('A pipeline so pode mover para o funil anterior ou proximo.');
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
