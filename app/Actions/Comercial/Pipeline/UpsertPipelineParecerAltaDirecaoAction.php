<?php

namespace App\Actions\Comercial\Pipeline;

use App\Actions\Comercial\Pipeline\Concerns\FormatsPipeline;
use App\Actions\Comercial\Pipeline\Concerns\ResolvesAuthenticatedUser;
use App\Models\Comercial\Pipeline\Pipeline;
use App\Repositories\Comercial\PipelineRepository;
use App\Services\Comercial\PipelineAuditLogger;
use DomainException;
use Illuminate\Support\Facades\DB;

class UpsertPipelineParecerAltaDirecaoAction
{
    use FormatsPipeline;
    use ResolvesAuthenticatedUser;

    public function __construct(
        private readonly PipelineRepository $repository,
        private readonly PipelineAuditLogger $auditLogger
    ) {
    }

    public function execute(string $uuid, array $data): array
    {
        $this->authenticatedUser();

        $pipeline = $this->repository->findByUuidOrFail($uuid);
        $this->assertPipelineCanReceiveParecer($pipeline);

        $pipeline = DB::transaction(function () use ($pipeline, $data) {
            $analiseCredito = $this->repository->firstOrCreateAnaliseCredito($pipeline);
            if ($analiseCredito->wasRecentlyCreated) {
                $this->auditLogger->log(
                    $pipeline->uuid,
                    'create',
                    'analise_credito',
                    $analiseCredito->uuid,
                    null,
                    $analiseCredito->toArray()
                );
            }

            $payload = [
                'parecer' => $data['parecer'],
                'motivo_alterar' => $data['parecer'] === 'ALTERAR' ? $data['motivo_alterar'] : null,
                'observacoes' => $data['observacoes'] ?? null,
                'motivo_reprovacao_uuid' => $data['parecer'] === 'REPROVADO'
                    ? $data['motivo_reprovacao_uuid']
                    : null,
            ];

            $parecerChange = $this->repository->upsertParecerAltaDirecao($analiseCredito, $payload);
            $this->auditLogger->log(
                $pipeline->uuid,
                $parecerChange['before'] ? 'update' : 'create',
                'parecer_alta_direcao',
                $parecerChange['after']->uuid,
                $parecerChange['before'],
                $parecerChange['after']->toArray()
            );

            $pipeline = $this->applyParecerDecision($pipeline, $payload);

            return $this->repository->findByUuidWithDetailsOrFail($pipeline->uuid);
        });

        return [
            'data' => $this->formatPipelineDetail($pipeline),
        ];
    }

    private function assertPipelineCanReceiveParecer(Pipeline $pipeline): void
    {
        if ((int) $pipeline->funil !== 4 || !$pipeline->ativo) {
            throw new DomainException(
                'O parecer da alta direcao so pode ser informado para pipeline ativa no funil 4.'
            );
        }
    }

    private function applyParecerDecision(Pipeline $pipeline, array $payload): Pipeline
    {
        $changes = [];

        if ($payload['parecer'] === 'APROVADO') {
            $changes['funil'] = 5;
        }

        if ($payload['parecer'] === 'ALTERAR') {
            $targetFunil = match ($payload['motivo_alterar']) {
                'ALTERACAO_PRODUTO' => 2,
                'ALTERACAO_DOCUMENTACAO' => 3,
                default => 4,
            };

            if ($targetFunil !== (int) $pipeline->funil) {
                $changes['funil'] = $targetFunil;
            }
        }

        if ($payload['parecer'] === 'REPROVADO') {
            $changes['ativo'] = false;
        }

        if ($changes === []) {
            return $pipeline;
        }

        $before = $pipeline->toArray();
        $pipeline = $this->repository->update($pipeline, $changes);

        if (array_key_exists('funil', $changes)) {
            $this->repository->createTransacaoFunil($pipeline, (int) $changes['funil']);
        }

        $this->auditLogger->log(
            $pipeline->uuid,
            'update',
            'pipeline',
            $pipeline->uuid,
            $before,
            $pipeline->toArray()
        );

        return $pipeline;
    }
}
