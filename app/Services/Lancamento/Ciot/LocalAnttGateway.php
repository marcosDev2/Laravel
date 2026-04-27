<?php

namespace App\Services\Lancamento\Ciot;

use App\DTOs\Lancamento\Ciot\CiotAuthContext;
use App\DTOs\Lancamento\Ciot\CiotRequestData;
use App\Services\Lancamento\Ciot\Contracts\AnttGatewayInterface;
use Symfony\Component\HttpKernel\Exception\HttpException;

class LocalAnttGateway implements AnttGatewayInterface
{
    public function validateTransportador(CiotRequestData $data, CiotAuthContext $context): void
    {
        $rntrc = preg_replace('/\D/', '', (string) ($data->contratado['rntrc'] ?? ''));
        $cpfCnpj = preg_replace('/\D/', '', (string) ($data->contratado['cpf_cnpj'] ?? ''));

        if (! in_array(strlen($rntrc), [8, 9], true) || ! in_array(strlen($cpfCnpj), [11, 14], true)) {
            throw new HttpException(422, 'O RNTRC do contratado precisa estar ativo na ANTT.');
        }
    }

    public function validateFrota(CiotRequestData $data, CiotAuthContext $context): void
    {
        $veiculos = [[
            'placa' => $data->veiculo['placa'] ?? null,
            'rntrc' => $data->veiculo['rntrc'] ?? null,
        ]];

        foreach ($data->carretas as $carreta) {
            $veiculos[] = [
                'placa' => $carreta['placa'] ?? null,
                'rntrc' => $carreta['rntrc'] ?? null,
            ];
        }

        foreach ($veiculos as $veiculo) {
            $placa = strtoupper(trim((string) ($veiculo['placa'] ?? '')));
            $rntrc = preg_replace('/\D/', '', (string) ($veiculo['rntrc'] ?? ''));

            if ($placa === '' || ! in_array(strlen($rntrc), [8, 9], true)) {
                throw new HttpException(422, 'O sistema consulta a frota na ANTT.');
            }
        }
    }
}
