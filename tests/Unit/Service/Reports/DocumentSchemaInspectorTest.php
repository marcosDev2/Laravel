<?php

namespace Tests\Unit\Service\Reports;

use App\Services\Reports\DocumentSchemaInspector;
use PHPUnit\Framework\TestCase;

class DocumentSchemaInspectorTest extends TestCase
{
    public function test_detects_consistent_object_array_as_table(): void
    {
        $inspector = new DocumentSchemaInspector();

        $inspection = $inspector->inspectArray([
            ['nome' => 'Maria', 'perfil' => 'Admin'],
            ['nome' => 'Joao', 'perfil' => 'Operador'],
        ]);

        $this->assertTrue($inspection['is_table']);
        $this->assertFalse($inspection['is_inconsistent_array']);
        $this->assertSame(['nome', 'perfil'], $inspection['columns']);
    }

    public function test_detects_inconsistent_array_shape(): void
    {
        $inspector = new DocumentSchemaInspector();

        $inspection = $inspector->inspectArray([
            ['nome' => 'Maria'],
            'valor avulso',
            123,
        ]);

        $this->assertFalse($inspection['is_table']);
        $this->assertTrue($inspection['is_inconsistent_array']);
        $this->assertSame([], $inspection['columns']);
    }

    public function test_detects_primitive_list_array(): void
    {
        $inspector = new DocumentSchemaInspector();

        $inspection = $inspector->inspectArray(['premium', 'vip', true]);

        $this->assertTrue($inspection['is_primitive_list']);
        $this->assertFalse($inspection['is_associative']);
        $this->assertFalse($inspection['is_table']);
    }
}
