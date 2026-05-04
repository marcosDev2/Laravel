<?php

namespace App\Services\Lancamento\Ciot\Contracts;

use App\DTOs\Lancamento\Ciot\CiotAuthContext;
use App\DTOs\Lancamento\Ciot\CiotRequestData;

interface CiotGatewayInterface
{
    /**
     * @return array{numero:string,inteiro_base:string,protocolo_antt:?string,tipo_operacao:string,payload_resposta:array<string,mixed>}
     */
    public function emitir(CiotRequestData $data, CiotAuthContext $context, int $numeroUnico): array;

    /**
     * @return array{protocolo_antt:?string,payload_resposta:array<string,mixed>}
     */
    public function cancelar(string $ciotNumero, string $motivo): array;

    /**
     * @param  array<string, mixed>  $payload
     * @return array{protocolo_antt:?string,payload_resposta:array<string,mixed>}
     */
    public function encerrar(string $ciotNumero, int $tipoViagem, array $payload): array;
}
