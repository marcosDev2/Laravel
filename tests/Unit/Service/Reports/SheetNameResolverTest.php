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

    public function test_resolve_preserves_limit_when_applying_suffix_to_long_name(): void
    {
        $resolver = new SheetNameResolver();

        $first = $resolver->resolve('Planilha com nome muito muito muito longo para relatorio');
        $second = $resolver->resolve('Planilha com nome muito muito muito longo para relatorio', [$first]);

        $this->assertLessThanOrEqual(31, strlen($first));
        $this->assertLessThanOrEqual(31, strlen($second));
        $this->assertStringEndsWith('-2', $second);
    }

    public function test_resolve_deduplicates_sheet_names_case_insensitively(): void
    {
        $resolver = new SheetNameResolver();

        $resolved = $resolver->resolve('empresa contatos', ['Empresa Contatos']);

        $this->assertSame('empresa contatos-2', $resolved);
    }
}
