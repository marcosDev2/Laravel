<?php

namespace App\Services\Lancamento\Ciot\Support;

use Carbon\CarbonInterface;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AnttOperationIdGenerator
{
    public function generate(int $numeroUnico, ?CarbonInterface $dataDeclaracao = null): string
    {
        $codigoIpef = preg_replace('/\D/', '', (string) config('services.antt.ciot_ipef_codigo'));

        if ($codigoIpef === '') {
            throw new HttpException(500, 'Configuracao do codigo IPEF do CIOT incompleta.');
        }

        $codigoIpef = str_pad(substr($codigoIpef, -2), 2, '0', STR_PAD_LEFT);
        $sequencialDigitos = (int) config('services.antt.ciot_sequencial_digitos', 9);

        if ($sequencialDigitos !== 9) {
            throw new HttpException(500, 'Configuracao do sequencial do CIOT invalida.');
        }

        $sequencial = $this->resolveSequencial($numeroUnico, $sequencialDigitos);
        $anoDeclaracao = (string) ($dataDeclaracao?->setTimezone('America/Sao_Paulo')->format('y') ?? now('America/Sao_Paulo')->format('y'));
        $dv = $this->calculateLuhnDigit($anoDeclaracao, $codigoIpef, $sequencial);

        return $codigoIpef.$dv.$sequencial;
    }

    private function resolveSequencial(int $numeroUnico, int $sequencialDigitos): string
    {
        if ($numeroUnico <= 0) {
            throw new HttpException(500, 'Numero unico do lancamento invalido para gerar o CIOT.');
        }

        $sequencial = (string) $numeroUnico;

        if (strlen($sequencial) > $sequencialDigitos) {
            throw new HttpException(500, 'Numero unico do lancamento excede o limite do sequencial do CIOT.');
        }

        return str_pad($sequencial, $sequencialDigitos, '0', STR_PAD_LEFT);
    }

    private function calculateLuhnDigit(string $anoDeclaracao, string $codigoIpef, string $sequencial): string
    {
        $digits = $anoDeclaracao.$codigoIpef.$sequencial;
        $sum = 0;
        $multiplier = 2;

        for ($index = strlen($digits) - 1; $index >= 0; $index--) {
            $product = ((int) $digits[$index]) * $multiplier;
            $sum += $product > 9 ? intdiv($product, 10) + ($product % 10) : $product;
            $multiplier = $multiplier === 2 ? 1 : 2;
        }

        $rest = $sum % 10;

        return (string) ($rest === 0 ? 0 : 10 - $rest);
    }
}
