<?php

namespace App\Actions\Lancamento\Produtos\Ciot;

use App\DTOs\Lancamento\Ciot\CiotAuthContext;
use App\Repositories\Lancamento\Ciot\CiotRepository;
use App\Services\Lancamento\Ciot\Contracts\CiotGatewayInterface;
use App\Services\Lancamento\IntegrationAuditContext;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CloseCiotAction
{
    public function __construct(
        private readonly CiotRepository $repository,
        private readonly CiotGatewayInterface $ciotGateway,
        private readonly IntegrationAuditContext $integrationAuditContext,
    ) {
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{data: array<string, mixed>}
     */
    public function execute(string $ciotNumero, array $payload, CiotAuthContext $context): array
    {
        $ciotNumero = trim($ciotNumero);

        if ($ciotNumero === '') {
            throw new HttpException(404, 'CIOT nao encontrado.');
        }

        $ciot = $this->repository->findForCloseByCiotNumero($ciotNumero, $context->contratanteTransportadoraUuid);

        if ($ciot === null) {
            throw new HttpException(404, 'CIOT nao encontrado.');
        }

        $this->integrationAuditContext->setLancamentoUuid($ciot['lancamento_uuid']);

        if (($ciot['status'] ?? null) === 'ENCERRADO') {
            throw new HttpException(422, 'Nao e possivel encerrar CIOT ja encerrado.');
        }

        if (($ciot['status'] ?? null) === 'CANCELADO') {
            throw new HttpException(422, 'Nao e possivel encerrar CIOT cancelado.');
        }

        if (($ciot['status'] ?? null) !== 'EMITIDO') {
            throw new HttpException(422, 'Status atual nao permite encerramento.');
        }

        $tipoViagem = (int) ($ciot['tipo_viagem'] ?? 0);
        $payloadNormalizado = $this->normalizePayload($tipoViagem, $payload);
        $gatewayResponse = $this->ciotGateway->encerrar($ciotNumero, $tipoViagem, $payloadNormalizado);
        $encerradoEm = now(config('app.timezone'));

        DB::transaction(function () use ($ciot, $payloadNormalizado, $gatewayResponse, $encerradoEm): void {
            $this->repository->markCiotAsClosed(
                $ciot['lancamento_uuid'],
                $payloadNormalizado,
                $gatewayResponse['protocolo_antt'],
                $gatewayResponse['payload_resposta'],
                $encerradoEm,
            );
        });

        return [
            'data' => [
                'ciot_numero' => $ciotNumero,
                'status' => 'ENCERRADO',
                'protocolo_antt' => $gatewayResponse['protocolo_antt'],
                'encerrado_em' => $encerradoEm->toISOString(),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function normalizePayload(int $tipoViagem, array $payload): array
    {
        if ($tipoViagem === 3) {
            $rotas = array_values(array_filter(
                array_map(function (mixed $rota): ?array {
                    if (! is_array($rota)) {
                        return null;
                    }

                    return [
                        'codigo_municipio_origem' => trim((string) ($rota['codigo_municipio_origem'] ?? '')),
                        'codigo_municipio_destino' => trim((string) ($rota['codigo_municipio_destino'] ?? '')),
                        'codigo_natureza_carga' => strtoupper(trim((string) ($rota['codigo_natureza_carga'] ?? ''))),
                        'peso_carga' => is_numeric($rota['peso_carga'] ?? null) ? round((float) $rota['peso_carga'], 2) : null,
                        'quantidade_viagens' => is_numeric($rota['quantidade_viagens'] ?? null) ? (int) $rota['quantidade_viagens'] : null,
                    ];
                }, $payload['rotas'] ?? []),
                static fn (?array $rota): bool => $rota !== null
            ));

            return [
                'rotas' => $rotas,
            ];
        }

        return [
            'peso_carga_total' => round((float) ($payload['peso_carga_total'] ?? 0), 2),
        ];
    }
}
