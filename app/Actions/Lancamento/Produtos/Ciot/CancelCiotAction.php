<?php

namespace App\Actions\Lancamento\Produtos\Ciot;

use App\DTOs\Lancamento\Ciot\CiotAuthContext;
use App\Repositories\Lancamento\Ciot\CiotRepository;
use App\Repositories\Lancamento\LancamentoItemRepository;
use App\Services\Lancamento\Ciot\Contracts\CiotGatewayInterface;
use App\Services\Lancamento\Ciot\Support\CiotCancellationDeadlineValidator;
use App\Services\Lancamento\IntegrationAuditContext;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CancelCiotAction
{
    public function __construct(
        private readonly CiotRepository $repository,
        private readonly CiotGatewayInterface $ciotGateway,
        private readonly LancamentoItemRepository $lancamentoItemRepository,
        private readonly IntegrationAuditContext $integrationAuditContext,
        private readonly CiotCancellationDeadlineValidator $deadlineValidator,
    ) {
    }

    /**
     * @param  array{motivo:string}  $payload
     * @return array{data: array<string, mixed>}
     */
    public function execute(string $ciotNumero, array $payload, CiotAuthContext $context): array
    {
        $ciotNumero = trim($ciotNumero);

        if ($ciotNumero === '') {
            throw new HttpException(404, 'CIOT nao encontrado.');
        }

        $ciot = $this->repository->findForCancelByCiotNumero($ciotNumero, $context->contratanteTransportadoraUuid);

        if ($ciot === null) {
            throw new HttpException(404, 'CIOT nao encontrado.');
        }

        $this->integrationAuditContext->setLancamentoUuid($ciot['lancamento_uuid']);

        if (($ciot['status'] ?? null) === 'CANCELADO') {
            throw new HttpException(422, 'CIOT ja cancelado.');
        }

        if (($ciot['status'] ?? null) !== 'EMITIDO') {
            throw new HttpException(422, 'Status atual nao permite cancelamento.');
        }

        $motivo = trim((string) ($payload['motivo'] ?? ''));

        if ($motivo === '') {
            throw new HttpException(422, 'O motivo informado e invalido.');
        }

        $this->deadlineValidator->validate(
            (int) ($ciot['tipo_viagem'] ?? 0),
            $ciot['data_inicio'] ?? null,
            $ciot['data_fim'] ?? null,
            $ciot['emitido_em'] ?? null,
        );

        $gatewayResponse = $this->ciotGateway->cancelar($ciotNumero, $motivo);
        $canceladoEm = now(config('app.timezone'));

        DB::transaction(function () use ($ciot, $motivo, $gatewayResponse, $canceladoEm): void {
            $this->repository->markCiotAsCanceled(
                $ciot['lancamento_uuid'],
                $motivo,
                $gatewayResponse['protocolo_antt'],
                $gatewayResponse['payload_resposta'],
                $canceladoEm,
            );
            $this->lancamentoItemRepository->cancelByLancamentoUuidAndStatus($ciot['lancamento_uuid'], ['L']);
        });

        return [
            'data' => [
                'ciot_numero' => $ciotNumero,
                'status' => 'CANCELADO',
                'protocolo_antt' => $gatewayResponse['protocolo_antt'],
                'cancelado_em' => $canceladoEm->toISOString(),
            ],
        ];
    }
}
