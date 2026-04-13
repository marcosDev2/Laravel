<?php

namespace App\Services\Lancamento\Ciot;

use App\Services\Lancamento\Ciot\Contracts\AnttGatewayInterface;
use Symfony\Component\HttpKernel\Exception\HttpException;

class LocalAnttGateway implements AnttGatewayInterface
{
    public function validateTransportador(string $rntrc, string $cpfCnpj): void
    {
        $rntrc = preg_replace('/\D/', '', $rntrc);
        $cpfCnpj = preg_replace('/\D/', '', $cpfCnpj);

        if (! in_array(strlen($rntrc), [8, 9], true) || ! in_array(strlen($cpfCnpj), [11, 14], true)) {
            throw new HttpException(422, 'O RNTRC do contratado precisa estar ativo na ANTT.');
        }
    }

    public function validateFrota(array $veiculos): void
    {
        foreach ($veiculos as $veiculo) {
            $placa = strtoupper(trim((string) ($veiculo['placa'] ?? '')));
            $rntrc = preg_replace('/\D/', '', (string) ($veiculo['rntrc'] ?? ''));

            if ($placa === '' || ! in_array(strlen($rntrc), [8, 9], true)) {
                throw new HttpException(422, 'O sistema consulta a frota na ANTT.');
            }
        }
    }
}
