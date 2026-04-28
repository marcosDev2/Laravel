<?php

namespace App\Services\Lancamento\Ciot\Support;

use Symfony\Component\HttpKernel\Exception\HttpException;

class AnttOperationIdGenerator
{
    public function generate(): string
    {
        $codigoIpef = preg_replace('/\D/', '', (string) config('services.antt.ciot_ipef_codigo'));

        if ($codigoIpef === '') {
            throw new HttpException(500, 'Configuracao do codigo IPEF do CIOT incompleta.');
        }

        $sequencialDigitos = max(1, (int) config('services.antt.ciot_sequencial_digitos', 9));
        $sequencialMax = (10 ** min($sequencialDigitos, 9)) - 1;
        $sequencial = str_pad((string) random_int(0, $sequencialMax), $sequencialDigitos, '0', STR_PAD_LEFT);
        $dv = $this->calculateLuhnDigit($codigoIpef, $sequencial);

        return $codigoIpef.$dv.$sequencial;
    }

    private function calculateLuhnDigit(string $codigoIpef, string $sequencial): string
    {
        for ($dv = 0; $dv <= 9; $dv++) {
            $candidate = $codigoIpef.$dv.$sequencial;

            if ($this->isValidLuhn($candidate)) {
                return (string) $dv;
            }
        }

        throw new HttpException(500, 'Nao foi possivel calcular o DV do CIOT.');
    }

    private function isValidLuhn(string $digits): bool
    {
        $sum = 0;
        $shouldDouble = false;

        for ($index = strlen($digits) - 1; $index >= 0; $index--) {
            $digit = (int) $digits[$index];

            if ($shouldDouble) {
                $digit *= 2;

                if ($digit > 9) {
                    $digit -= 9;
                }
            }

            $sum += $digit;
            $shouldDouble = ! $shouldDouble;
        }

        return $sum % 10 === 0;
    }
}
