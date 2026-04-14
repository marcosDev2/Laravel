<?php

namespace Tests\Unit\Service\Reports;

use App\Services\Reports\JsonNodeClassifier;
use PHPUnit\Framework\TestCase;

class JsonNodeClassifierTest extends TestCase
{
    public function test_classifies_associative_array_as_section(): void
    {
        $classifier = new JsonNodeClassifier();

        $this->assertSame('section', $classifier->classify([
            'cliente' => 'Empresa XPTO',
        ]));
    }

    public function test_classifies_consistent_object_array_as_table(): void
    {
        $classifier = new JsonNodeClassifier();

        $this->assertSame('table', $classifier->classify([
            ['nome' => 'Maria', 'perfil' => 'Admin'],
            ['nome' => 'Joao', 'perfil' => 'Operador'],
        ]));
    }

    public function test_classifies_primitive_array_as_list(): void
    {
        $classifier = new JsonNodeClassifier();

        $this->assertSame('list', $classifier->classify(['premium', 'vip']));
    }

    public function test_classifies_scalar_as_field_and_null_as_empty(): void
    {
        $classifier = new JsonNodeClassifier();

        $this->assertSame('field', $classifier->classify('XPTO'));
        $this->assertSame('empty', $classifier->classify(null));
    }

    public function test_classifies_mixed_array_as_section(): void
    {
        $classifier = new JsonNodeClassifier();

        $this->assertSame('section', $classifier->classify([
            ['nome' => 'Maria'],
            'valor avulso',
        ]));
    }

    public function test_detects_source_types_and_empty_kinds(): void
    {
        $classifier = new JsonNodeClassifier();

        $this->assertSame('object', $classifier->detectSourceType(['cliente' => 'XPTO']));
        $this->assertSame('array', $classifier->detectSourceType(['vip', 'premium']));
        $this->assertSame('boolean', $classifier->detectSourceType(true));

        $this->assertSame('null', $classifier->detectEmptyKind(null));
        $this->assertSame('empty_array', $classifier->detectEmptyKind([]));
        $this->assertSame('empty_object', $classifier->detectEmptyKind(['campo' => null]));
        $this->assertSame('empty_string', $classifier->detectEmptyKind('   '));
    }
}
