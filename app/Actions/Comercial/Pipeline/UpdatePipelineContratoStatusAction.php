<?php

namespace App\Actions\Comercial\Pipeline;

use App\Repositories\Comercial\PipelineRepository;
use App\Services\Comercial\PipelineAuditLogger;
use Illuminate\Support\Facades\DB;

class UpdatePipelineContratoStatusAction
{
    public function __construct(
        private readonly PipelineRepository $repository,
        private readonly AdvancePipelineFunilAction $advancePipelineFunilAction,
        private readonly PipelineAuditLogger $auditLogger,
    ) {
    }

    public function execute(string $envelopeId, string $status): array
    {
        $contrato = $this->repository->findContratoByEnvelopeId($envelopeId);
        if ($contrato === null) {
            return [
                'data' => [
                    'updated' => false,
                    'envelope_id' => $envelopeId,
                    'status' => $this->normalizeStatus($status),
                ],
            ];
        }

        $normalizedStatus = $this->normalizeStatus($status);
        if ($normalizedStatus === null) {
            return [
                'data' => [
                    'updated' => false,
                    'envelope_id' => $envelopeId,
                    'status' => null,
                ],
            ];
        }

        $pipeline = $this->repository->findByUuidOrFail($contrato->pipeline_uuid);

        DB::transaction(function () use ($contrato, $normalizedStatus, $pipeline) {
            $before = $contrato->toArray();

            if ($contrato->status !== 'completed') {
                $payload = [
                    'status' => $normalizedStatus,
                ];

                if ($normalizedStatus === 'completed' && $contrato->assinado_em === null) {
                    $payload['assinado_em'] = now();
                }

                $contrato = $this->repository->updateContrato($contrato, $payload);

                $this->auditLogger->log(
                    $pipeline->uuid,
                    'update',
                    'pipeline_contrato',
                    $contrato->uuid,
                    $before,
                    $contrato->toArray()
                );
            }

            if ($normalizedStatus === 'completed' && (int) $pipeline->funil === 5) {
                $this->advancePipelineFunilAction->execute($pipeline->uuid, 6, true);
            }
        });

        $updatedContrato = $this->repository->findContratoByEnvelopeId($envelopeId);

        return [
            'data' => [
                'updated' => true,
                'pipeline_uuid' => $pipeline->uuid,
                'envelope_id' => $envelopeId,
                'status' => $updatedContrato?->status,
                'assinado_em' => $updatedContrato?->assinado_em?->toISOString(),
            ],
        ];
    }

    private function normalizeStatus(string $status): ?string
    {
        $normalized = strtolower(trim($status));
        $normalized = str_starts_with($normalized, 'envelope-')
            ? substr($normalized, strlen('envelope-'))
            : $normalized;

        return match ($normalized) {
            'created', 'sent' => 'sent',
            'delivered' => 'delivered',
            'completed' => 'completed',
            'declined', 'voided' => 'declined',
            default => null,
        };
    }
}
