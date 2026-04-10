<?php

namespace Tests\Unit\Service\Reports;

use App\Services\Reports\JsonTabularProjectionBuilder;
use PHPUnit\Framework\TestCase;

class JsonTabularProjectionBuilderTest extends TestCase
{
    public function test_build_flatten_maps_nested_objects_into_deterministic_columns(): void
    {
        $builder = new JsonTabularProjectionBuilder();

        $projection = $builder->build([
            'empresa' => [
                'nome' => 'Empresa XPTO',
                'endereco' => [
                    'cidade' => 'Cuiaba',
                    'estado' => 'MT',
                ],
            ],
        ], [
            'strategy' => 'flatten',
        ]);

        $sheet = $projection['sheets'][0];

        $this->assertSame(['empresa.nome', 'empresa.endereco.cidade', 'empresa.endereco.estado'], $sheet['headings']);
        $this->assertSame('Empresa XPTO', $sheet['rows'][0][0]);
        $this->assertSame('Cuiaba', $sheet['rows'][0][1]);
        $this->assertSame('MT', $sheet['rows'][0][2]);
    }

    public function test_build_explode_duplicates_parent_context_for_each_row(): void
    {
        $builder = new JsonTabularProjectionBuilder();

        $projection = $builder->build([
            'empresa' => [
                'nome' => 'Empresa XPTO',
                'contatos' => [
                    ['nome' => 'Maria', 'cargo' => 'Financeiro'],
                    ['nome' => 'Joao', 'cargo' => 'Operacoes'],
                ],
            ],
        ], [
            'strategy' => 'explode',
            'explode_paths' => ['empresa.contatos'],
        ]);

        $sheet = $projection['sheets'][0];

        $this->assertSame(['empresa.nome', 'empresa.contatos.nome', 'empresa.contatos.cargo'], $sheet['headings']);
        $this->assertSame('Empresa XPTO', $sheet['rows'][0][0]);
        $this->assertSame('Maria', $sheet['rows'][0][1]);
        $this->assertSame('Joao', $sheet['rows'][1][1]);
    }

    public function test_build_joins_primitive_arrays_with_delimiter(): void
    {
        $builder = new JsonTabularProjectionBuilder();

        $projection = $builder->build([
            'tags' => ['vip', 'premium', true],
        ], [
            'strategy' => 'flatten',
            'delimiter' => ' | ',
        ]);

        $sheet = $projection['sheets'][0];

        $this->assertSame(['tags'], $sheet['headings']);
        $this->assertSame('vip | premium | Sim', $sheet['rows'][0][0]);
    }

    public function test_build_unions_columns_for_inconsistent_object_arrays(): void
    {
        $builder = new JsonTabularProjectionBuilder();

        $projection = $builder->build([
            ['nome' => 'Maria', 'cidade' => 'Cuiaba'],
            ['nome' => 'Joao', 'cargo' => 'Operacoes'],
        ], [
            'strategy' => 'flatten',
        ]);

        $sheet = $projection['sheets'][0];

        $this->assertSame(['nome', 'cidade', 'cargo'], $sheet['headings']);
        $this->assertSame('Maria', $sheet['rows'][0][0]);
        $this->assertNull($sheet['rows'][0][2]);
        $this->assertSame('Operacoes', $sheet['rows'][1][2]);
    }

    public function test_build_serializes_nested_arrays_instead_of_creating_cartesian_explosion(): void
    {
        $builder = new JsonTabularProjectionBuilder();

        $projection = $builder->build([
            'clientes' => [
                [
                    'nome' => 'Empresa XPTO',
                    'contratos' => [
                        ['numero' => 'C-1'],
                        ['numero' => 'C-2'],
                    ],
                ],
            ],
        ], [
            'strategy' => 'explode',
            'explode_paths' => ['clientes'],
        ]);

        $sheet = $projection['sheets'][0];

        $this->assertSame(['clientes.nome', 'clientes.contratos'], $sheet['headings']);
        $this->assertCount(1, $sheet['rows']);
        $this->assertSame('[{"numero":"C-1"},{"numero":"C-2"}]', $sheet['rows'][0][1]);
    }
}
