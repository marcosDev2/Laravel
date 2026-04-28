<?php

namespace Tests\Unit\Services\Lancamento\Ciot;

use App\Services\Lancamento\Ciot\Support\AnttOperationIdGenerator;
use Illuminate\Support\Facades\Config;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AnttOperationIdGeneratorTest extends TestCase
{
    public function test_generate_returns_codigo_ipef_dv_and_padded_sequence(): void
    {
        Config::set('services.antt.ciot_ipef_codigo', '12345678');
        Config::set('services.antt.ciot_sequencial_digitos', 9);

        $numero = app(AnttOperationIdGenerator::class)->generate();

        $this->assertMatchesRegularExpression('/^\d{18}$/', $numero);
        $this->assertSame('12345678', substr($numero, 0, 8));
        $this->assertTrue($this->isValidLuhn($numero));
    }

    public function test_generate_throws_when_codigo_ipef_is_missing(): void
    {
        Config::set('services.antt.ciot_ipef_codigo', null);
        Config::set('services.antt.ciot_sequencial_digitos', 9);

        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Configuracao do codigo IPEF do CIOT incompleta.');

        app(AnttOperationIdGenerator::class)->generate();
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
