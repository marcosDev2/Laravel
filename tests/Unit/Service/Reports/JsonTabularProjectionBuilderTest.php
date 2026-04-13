<?php

namespace Tests\Unit\Service\Reports;

use App\Services\Reports\JsonTabularProjectionBuilder;
use InvalidArgumentException;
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

    public function test_build_explode_keeps_missing_fields_as_empty_cells(): void
    {
        $builder = new JsonTabularProjectionBuilder();

        $projection = $builder->build([
            'empresa' => [
                'nome' => 'Empresa XPTO',
                'contatos' => [
                    ['nome' => 'Maria', 'cargo' => 'Financeiro'],
                    ['nome' => 'Joao'],
                ],
            ],
        ], [
            'strategy' => 'explode',
            'explode_paths' => ['empresa.contatos'],
        ]);

        $sheet = $projection['sheets'][0];

        $this->assertSame(['empresa.nome', 'empresa.contatos.nome', 'empresa.contatos.cargo'], $sheet['headings']);
        $this->assertSame('Joao', $sheet['rows'][1][1]);
        $this->assertNull($sheet['rows'][1][2]);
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

    public function test_build_multi_sheet_generates_root_and_derived_sheets_for_tableable_arrays(): void
    {
        $builder = new JsonTabularProjectionBuilder();

        $projection = $builder->build([
            'empresa' => [
                'nome' => 'Empresa XPTO',
                'contatos' => [
                    ['nome' => 'Maria', 'cargo' => 'Financeiro'],
                    ['nome' => 'Joao', 'cargo' => 'Operacoes'],
                ],
                'contratos' => [
                    ['numero' => 'CTR-01', 'status' => 'ativo'],
                ],
            ],
        ], [
            'strategy' => 'multi_sheet',
        ]);

        $this->assertSame('multi_sheet', $projection['strategy']);
        $this->assertCount(3, $projection['sheets']);
        $this->assertSame('Root', $projection['sheets'][0]['name']);
        $this->assertSame('empresa contatos', $projection['sheets'][1]['name']);
        $this->assertSame(['empresa.nome', 'empresa.contatos.nome', 'empresa.contatos.cargo'], $projection['sheets'][1]['headings']);
        $this->assertSame('Empresa XPTO', $projection['sheets'][1]['rows'][0][0]);
        $this->assertSame('Maria', $projection['sheets'][1]['rows'][0][1]);
        $this->assertSame('empresa contratos', $projection['sheets'][2]['name']);
    }

    public function test_build_multi_sheet_does_not_include_sibling_object_arrays_as_context_columns(): void
    {
        $builder = new JsonTabularProjectionBuilder();

        $projection = $builder->build([
            'empresa' => [
                'nome' => 'Empresa XPTO',
                'contatos' => [
                    ['nome' => 'Maria', 'cargo' => 'Financeiro'],
                ],
                'contratos' => [
                    ['numero' => 'CTR-01', 'status' => 'ativo'],
                ],
            ],
        ], [
            'strategy' => 'multi_sheet',
        ]);

        $contactsSheet = $projection['sheets'][1];

        $this->assertSame(
            ['empresa.nome', 'empresa.contatos.nome', 'empresa.contatos.cargo'],
            $contactsSheet['headings'],
        );
    }

    public function test_build_auto_selects_multi_sheet_when_payload_has_multiple_relevant_collections(): void
    {
        $builder = new JsonTabularProjectionBuilder();

        $projection = $builder->build([
            'empresa' => [
                'nome' => 'Empresa XPTO',
                'contatos' => [
                    ['nome' => 'Maria'],
                ],
                'contratos' => [
                    ['numero' => 'CTR-01'],
                ],
            ],
        ], [
            'strategy' => 'auto',
        ]);

        $this->assertSame('multi_sheet', $projection['strategy']);
        $this->assertCount(3, $projection['sheets']);
    }

    public function test_build_auto_falls_back_to_flatten_for_mixed_array_payload(): void
    {
        $builder = new JsonTabularProjectionBuilder();

        $projection = $builder->build([
            'eventos' => [
                ['tipo' => 'erro', 'codigo' => 10],
                'evento manual',
            ],
        ], [
            'strategy' => 'auto',
        ]);

        $sheet = $projection['sheets'][0];

        $this->assertSame('flatten', $projection['strategy']);
        $this->assertSame(['eventos'], $sheet['headings']);
        $this->assertSame('[{"tipo":"erro","codigo":10},"evento manual"]', $sheet['rows'][0][0]);
    }

    public function test_build_flatten_handles_root_mixed_array_without_losing_order(): void
    {
        $builder = new JsonTabularProjectionBuilder();

        $projection = $builder->build([
            ['nome' => 'Maria', 'cidade' => 'Cuiaba'],
            'evento manual',
            ['nome' => 'Joao', 'cargo' => 'Operacoes'],
        ], [
            'strategy' => 'flatten',
        ]);

        $sheet = $projection['sheets'][0];

        $this->assertSame(['nome', 'cidade', 'value', 'cargo'], $sheet['headings']);
        $this->assertSame('Maria', $sheet['rows'][0][0]);
        $this->assertSame('evento manual', $sheet['rows'][1][2]);
        $this->assertSame('Joao', $sheet['rows'][2][0]);
        $this->assertSame('Operacoes', $sheet['rows'][2][3]);
    }

    public function test_build_sanitizes_values_with_excel_formula_prefixes(): void
    {
        $builder = new JsonTabularProjectionBuilder();

        $projection = $builder->build([
            'cliente' => [
                'nome' => '=CMD()',
                'saldo' => '-10',
            ],
        ], [
            'strategy' => 'flatten',
        ]);

        $sheet = $projection['sheets'][0];

        $this->assertSame(["'=CMD()", "'-10"], $sheet['rows'][0]);
    }

    public function test_build_explode_throws_clear_error_when_explicit_path_is_not_found(): void
    {
        $builder = new JsonTabularProjectionBuilder();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Não foi possível localizar o explode path informado no payload.');

        $builder->build([
            'empresa' => [
                'nome' => 'Empresa XPTO',
                'contatos' => [
                    ['nome' => 'Maria'],
                ],
            ],
        ], [
            'strategy' => 'explode',
            'explode_paths' => ['empresa.inexistente'],
        ]);
    }
}
