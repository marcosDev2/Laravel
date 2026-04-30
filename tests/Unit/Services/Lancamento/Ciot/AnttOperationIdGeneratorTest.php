<?php

namespace Tests\Unit\Services\Lancamento\Ciot;

use App\Services\Lancamento\Ciot\Support\AnttOperationIdGenerator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AnttOperationIdGeneratorTest extends TestCase
{
    public function test_generate_returns_codigo_ipef_dv_and_padded_sequence(): void
    {
        Config::set('services.antt.ciot_ipef_codigo', '44');
        Config::set('services.antt.ciot_sequencial_digitos', 9);

        $numero = app(AnttOperationIdGenerator::class)->generate(123, Carbon::parse('2026-04-28 10:00:00', 'America/Sao_Paulo'));

        $this->assertMatchesRegularExpression('/^\d{12}$/', $numero);
        $this->assertSame('44', substr($numero, 0, 2));
        $this->assertSame('000000123', substr($numero, -9));
        $this->assertTrue($this->isValidForDeclarationYear($numero, '2026'));
    }

    public function test_generate_matches_known_antt_example(): void
    {
        Config::set('services.antt.ciot_ipef_codigo', '99');
        Config::set('services.antt.ciot_sequencial_digitos', 9);

        $generator = new class extends AnttOperationIdGenerator
        {
            public function generateFromKnownSequence(string $year, string $ipef, string $sequencial): string
            {
                $reflection = new \ReflectionClass(AnttOperationIdGenerator::class);
                $method = $reflection->getMethod('calculateLuhnDigit');
                $method->setAccessible(true);
                $dv = $method->invoke($this, $year, $ipef, $sequencial);

                return $ipef.$dv.$sequencial;
            }
        };

        $this->assertSame('998000000126', $generator->generateFromKnownSequence('2011', '99', '000000126'));
    }

    public function test_generate_throws_when_codigo_ipef_is_missing(): void
    {
        Config::set('services.antt.ciot_ipef_codigo', null);
        Config::set('services.antt.ciot_sequencial_digitos', 9);

        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Configuracao do codigo IPEF do CIOT incompleta.');

        app(AnttOperationIdGenerator::class)->generate(1);
    }

    public function test_generate_throws_when_numero_unico_exceeds_supported_size(): void
    {
        Config::set('services.antt.ciot_ipef_codigo', '44');
        Config::set('services.antt.ciot_sequencial_digitos', 9);

        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Numero unico do lancamento excede o limite do sequencial do CIOT.');

        app(AnttOperationIdGenerator::class)->generate(1_000_000_000);
    }

    private function isValidForDeclarationYear(string $ciot, string $year): bool
    {
        $base = $year.substr($ciot, 0, 2).substr($ciot, 3);
        $sum = 0;
        $multiplier = 2;

        for ($index = strlen($base) - 1; $index >= 0; $index--) {
            $product = ((int) $base[$index]) * $multiplier;
            $sum += $product > 9 ? intdiv($product, 10) + ($product % 10) : $product;
            $multiplier = $multiplier === 2 ? 1 : 2;
        }

        $rest = $sum % 10;
        $dv = $rest === 0 ? 0 : 10 - $rest;

        return (string) $dv === $ciot[2];
    }
}
