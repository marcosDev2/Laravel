<?php

namespace Tests\Unit\Service\Reports;

use App\Services\Reports\ValueFormatter;
use PHPUnit\Framework\TestCase;

class ValueFormatterTest extends TestCase
{
    public function test_formats_boolean_and_null_values(): void
    {
        $formatter = new ValueFormatter();

        $this->assertSame('Sim', $formatter->format(true));
        $this->assertSame('Não', $formatter->format(false));
        $this->assertSame('Não informado', $formatter->format(null));
    }

    public function test_formats_dates_when_pattern_is_detected(): void
    {
        $formatter = new ValueFormatter();

        $this->assertSame('09/04/2026', $formatter->format('2026-04-09'));
        $this->assertSame('09/04/2026 14:30:00', $formatter->format('2026-04-09T14:30:00'));
    }

    public function test_formats_brazilian_amounts_when_key_indicates_monetary_value(): void
    {
        $formatter = new ValueFormatter();

        $this->assertSame('5.400,00', $formatter->format('5400.00', 'valor_pag'));
        $this->assertSame('50.784,68', $formatter->format(50784.68, 'valor_total'));
        $this->assertSame('0,00', $formatter->format(0, 'valor_total_despesa'));
    }

    public function test_does_not_format_numeric_identifiers_as_brazilian_amounts(): void
    {
        $formatter = new ValueFormatter();

        $this->assertSame('11386841000103', $formatter->format('11386841000103', 'cpf_cnpj'));
        $this->assertSame('29316596000620', $formatter->format('29316596000620', 'inpasa'));
        $this->assertSame('1', $formatter->format(1, 'quantidade'));
    }

    public function test_sanitizes_strings_safely(): void
    {
        $formatter = new ValueFormatter();

        $this->assertSame('Texto com espaços', $formatter->format("  Texto\tcom   espaços  "));
        $this->assertSame('Não informado', $formatter->formatString(" \n\t "));
    }
}
