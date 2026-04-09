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

    public function test_sanitizes_strings_safely(): void
    {
        $formatter = new ValueFormatter();

        $this->assertSame('Texto com espaços', $formatter->format("  Texto\tcom   espaços  "));
        $this->assertSame('Não informado', $formatter->formatString(" \n\t "));
    }
}
