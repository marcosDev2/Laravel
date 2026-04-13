<?php

namespace Tests\Unit\Service\Reports;

use App\Services\Reports\ExcelValueSanitizer;
use PHPUnit\Framework\TestCase;

class ExcelValueSanitizerTest extends TestCase
{
    public function test_escapes_formula_injection_prefixes(): void
    {
        $sanitizer = new ExcelValueSanitizer();

        $this->assertSame("'=SUM(A1:A2)", $sanitizer->sanitize('=SUM(A1:A2)'));
        $this->assertSame("'+cmd", $sanitizer->sanitize('+cmd'));
        $this->assertSame("'-10", $sanitizer->sanitize('-10'));
        $this->assertSame("'@usuario", $sanitizer->sanitize('@usuario'));
    }

    public function test_keeps_safe_values_unchanged(): void
    {
        $sanitizer = new ExcelValueSanitizer();

        $this->assertSame('Empresa XPTO', $sanitizer->sanitize('Empresa XPTO'));
        $this->assertSame(123, $sanitizer->sanitize(123));
        $this->assertSame('Sim', $sanitizer->sanitize(true));
    }

    public function test_serializes_complex_values_before_sanitizing(): void
    {
        $sanitizer = new ExcelValueSanitizer();

        $this->assertSame('{"nome":"Empresa XPTO"}', $sanitizer->sanitize(['nome' => 'Empresa XPTO']));
        $this->assertSame('', $sanitizer->sanitize(''));
        $this->assertNull($sanitizer->sanitize(null));
    }
}
