<?php

namespace Tests\Unit\Service\Reports;

use App\Services\Reports\SheetNameResolver;
use PHPUnit\Framework\TestCase;

class SheetNameResolverTest extends TestCase
{
    public function test_resolve_truncates_invalid_characters_and_limits_length(): void
    {
        $resolver = new SheetNameResolver();

        $resolved = $resolver->resolve('Planilha: extremamente/longa? com * caracteres invalidos e muitos detalhes');

        $this->assertLessThanOrEqual(31, strlen($resolved));
        $this->assertStringNotContainsString(':', $resolved);
        $this->assertStringNotContainsString('/', $resolved);
        $this->assertStringNotContainsString('*', $resolved);
    }

    public function test_resolve_deduplicates_sheet_names_with_suffix(): void
    {
        $resolver = new SheetNameResolver();

        $first = $resolver->resolve('Empresa Contatos');
        $second = $resolver->resolve('Empresa Contatos', [$first]);

        $this->assertSame('Empresa Contatos', $first);
        $this->assertSame('Empresa Contatos-2', $second);
    }
}
