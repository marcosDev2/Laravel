<?php

namespace App\Actions\Comercial\Pipeline;

use App\Actions\Comercial\Pipeline\Concerns\ResolvesAuthenticatedUser;
use App\Models\Comercial\Pipeline\Pipeline;
use App\Repositories\Comercial\PipelineRepository;
use App\Services\Comercial\PipelineAuditLogger;
use App\Services\Comercial\PipelineContratoPdfService;
use App\Services\Comercial\PipelineContratoSignatarioService;
use App\Services\Docusign\DocusignService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SendPipelineContratoAction
{
    use ResolvesAuthenticatedUser;

    public function __construct(
        private readonly PipelineRepository $repository,
        private readonly PipelineContratoPdfService $pipelineContratoPdfService,
        private readonly PipelineContratoSignatarioService $pipelineContratoSignatarioService,
        private readonly DocusignService $docusignService,
        private readonly PipelineAuditLogger $auditLogger,
    ) {
    }

    public function execute(string $uuid): array
    {
        $this->authenticatedUser();

        $pipeline = $this->repository->findByUuidWithDetailsOrFail($uuid);
        $pipeline->loadMissing([
            'pessoa.juridica',
            'pessoa.emails',
            'contratoParticipantes.pessoa',
            'produtos.produtoServico',
            'produtos.detalhe.tipoFaturamento',
        ]);

        $this->assertCanSend($pipeline);

        $existingContrato = $this->repository->findContratoByPipelineUuid($pipeline->uuid);
        if ($existingContrato !== null) {
            if (in_array($existingContrato->status, ['sent', 'delivered'], true)) {
                throw new DomainException('Ja existe um contrato em andamento para esta pipeline.');
            }

            if ($existingContrato->status === 'completed') {
                throw new DomainException('O contrato desta pipeline ja foi concluido.');
            }
        }

        $signatarios = $this->pipelineContratoSignatarioService->resolveForEnvelope($pipeline);
        $documento = $this->pipelineContratoPdfService->makeContrato($pipeline, $signatarios);
        $arquivoPath = $this->storeContratoPdf($pipeline->uuid, $documento['filename'], $documento['binary']);
        $envelope = $this->docusignService->createEnvelope(
            $documento['binary'],
            $documento['filename'],
            sprintf('Contrato Comercial - %s', $this->displayName($pipeline)),
            $signatarios
        );

        $contrato = DB::transaction(function () use ($pipeline, $existingContrato, $arquivoPath, $envelope) {
            $payload = [
                'envelope_id' => $envelope['envelope_id'],
                'status' => 'sent',
                'arquivo_path' => $arquivoPath,
                'assinado_em' => null,
            ];

            if ($existingContrato !== null) {
                $before = $existingContrato->toArray();
                $contrato = $this->repository->updateContrato($existingContrato, $payload);

                $this->auditLogger->log(
                    $pipeline->uuid,
                    'update',
                    'pipeline_contrato',
                    $contrato->uuid,
                    $before,
                    $contrato->toArray()
                );

                return $contrato;
            }

            $contrato = $this->repository->createContrato($pipeline, $payload);

            $this->auditLogger->log(
                $pipeline->uuid,
                'create',
                'pipeline_contrato',
                $contrato->uuid,
                null,
                $contrato->toArray()
            );

            return $contrato;
        });

        return [
            'data' => [
                'pipeline_uuid' => $pipeline->uuid,
                'contrato_uuid' => $contrato->uuid,
                'envelope_id' => $contrato->envelope_id,
                'status' => $contrato->status,
                'assinado_em' => $contrato->assinado_em?->toISOString(),
            ],
        ];
    }

    private function assertCanSend(Pipeline $pipeline): void
    {
        if (!(bool) $pipeline->ativo) {
            throw new DomainException('O contrato so pode ser enviado para pipeline ativa.');
        }

        if ((int) $pipeline->funil !== 5) {
            throw new DomainException('O contrato so pode ser enviado quando a pipeline estiver no funil 5.');
        }
    }

    private function storeContratoPdf(string $pipelineUuid, string $filename, string $binary): string
    {
        $disk = (string) config('services.docusign.contract_storage_disk', config('filesystems.default', 'local'));
        $path = sprintf(
            'comercial/pipeline-contrato/%s/%s-%s',
            $pipelineUuid,
            now()->format('YmdHis'),
            $filename
        );

        Storage::disk($disk)->put($path, $binary);

        return $path;
    }

    private function displayName(Pipeline $pipeline): string
    {
        return (string) ($pipeline->pessoa?->juridica?->nome_fantasia
            ?: $pipeline->pessoa?->nome
            ?: $pipeline->nome_contato
            ?: 'cliente');
    }
}
