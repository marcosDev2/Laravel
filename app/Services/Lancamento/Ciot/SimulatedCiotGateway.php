<?php

namespace App\Services\Lancamento\Ciot;

use App\DTOs\Lancamento\Ciot\CiotAuthContext;
use App\DTOs\Lancamento\Ciot\CiotRequestData;
use App\Services\Lancamento\Ciot\Contracts\CiotGatewayInterface;
use App\Services\Lancamento\Ciot\Support\AnttOperationIdGenerator;

class SimulatedCiotGateway implements CiotGatewayInterface
{
    public function __construct(
        private readonly AnttOperationIdGenerator $operationIdGenerator,
    ) {
    }

    public function emitir(CiotRequestData $data, CiotAuthContext $context, int $numeroUnico): array
    {
        $seed = $numeroUnico.'|'.$context->integracaoTokenUuid.'|'.$data->documentoNumero.'|'.$data->documentoSerie.'|'.$data->tipoViagem;
        $hash = preg_replace('/\D/', '', hash('sha256', $seed)) ?: '0';
        $inteiroBase = $this->operationIdGenerator->generate($numeroUnico);
        $numero = $inteiroBase.substr(str_pad($hash, 4, '0'), 0, 4);
        $tipoOperacao = $data->tipoViagem === 3 ? 'TAC_AGREGADO' : 'PADRAO';

        return [
            'numero' => $numero,
            'inteiro_base' => $inteiroBase,
            'protocolo_antt' => null,
            'tipo_operacao' => $tipoOperacao,
            'payload_resposta' => [
                'numero' => $numero,
                'inteiro_base' => $inteiroBase,
                'tipo_operacao' => $tipoOperacao,
                'status' => 'EMITIDO',
            ],
        ];
    }

    public function cancelar(string $ciotNumero, string $motivo): array
    {
        return [
            'protocolo_antt' => null,
            'payload_resposta' => [
                'numero' => $ciotNumero,
                'motivo' => $motivo,
                'status' => 'CANCELADO',
            ],
        ];
    }

    public function encerrar(string $ciotNumero, int $tipoViagem, array $payload): array
    {
        return [
            'protocolo_antt' => null,
            'payload_resposta' => [
                'numero' => $ciotNumero,
                'tipo_viagem' => $tipoViagem,
                'dados' => $payload,
                'status' => 'ENCERRADO',
            ],
        ];
    }
}
