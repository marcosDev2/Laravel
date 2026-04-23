<?php

namespace App\Services\Lancamento\Ciot;

use App\DTOs\Lancamento\Ciot\CiotAuthContext;
use App\DTOs\Lancamento\Ciot\CiotRequestData;
use App\Services\Lancamento\Ciot\Contracts\CiotGatewayInterface;

class SimulatedCiotGateway implements CiotGatewayInterface
{
    public function emitir(CiotRequestData $data, CiotAuthContext $context): array
    {
        $seed = ($context->integracaoAcessoUuid ?? '').'|'.$data->documentoNumero.'|'.$data->documentoSerie.'|'.$data->tipoViagem;
        $hash = preg_replace('/\D/', '', hash('sha256', $seed)) ?: '0';
        $numero = substr(str_pad($hash, 12, '0'), 0, 12);
        $inteiroBase = substr(str_pad(strrev($hash), 10, '0'), 0, 10);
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
}
