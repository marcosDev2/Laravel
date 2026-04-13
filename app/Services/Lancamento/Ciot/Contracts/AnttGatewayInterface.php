<?php

namespace App\Services\Lancamento\Ciot\Contracts;

interface AnttGatewayInterface
{
    public function validateTransportador(string $rntrc, string $cpfCnpj): void;

    /**
     * @param  array<int, array{placa:string,rntrc:string}>  $veiculos
     */
    public function validateFrota(array $veiculos): void;
}
