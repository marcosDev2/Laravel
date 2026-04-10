<?php

namespace Tests\Unit\Service\Reports;

use App\Services\Reports\DocumentLayoutBuilder;
use PHPUnit\Framework\TestCase;

class DocumentLayoutBuilderTest extends TestCase
{
    public function test_build_transforms_simple_section_into_details_structure(): void
    {
        $builder = new DocumentLayoutBuilder();

        $layout = $builder->build([
            'type' => 'section',
            'key' => 'root',
            'label' => 'Resumo',
            'depth' => 0,
            'children' => [
                [
                    'type' => 'field',
                    'key' => 'nome',
                    'label' => 'Nome',
                    'depth' => 1,
                    'children' => [],
                    'value' => 'Empresa XPTO',
                    'meta' => [
                        'formatted_value' => 'Empresa XPTO',
                    ],
                ],
            ],
            'value' => null,
            'meta' => [],
        ], [
            'title' => 'Resumo',
            'header' => [
                'report' => [
                    'number' => '123',
                ],
            ],
        ]);

        $this->assertSame('Resumo', $layout['title']);
        $this->assertSame('123', $layout['header']['report']['number']);
        $this->assertSame('details', $layout['document']['component']);
        $this->assertCount(1, $layout['blocks']);
        $this->assertSame('details', $layout['blocks'][0]['component']);
        $this->assertSame('Empresa XPTO', $layout['blocks'][0]['fields'][0]['value']);
    }

    public function test_build_prepares_table_headers_and_rows(): void
    {
        $builder = new DocumentLayoutBuilder();

        $layout = $builder->build([
            'type' => 'table',
            'key' => 'usuarios',
            'label' => 'Usuarios',
            'depth' => 0,
            'children' => [
                [
                    'type' => 'section',
                    'key' => '0',
                    'label' => 'Item 1',
                    'depth' => 1,
                    'children' => [
                        [
                            'type' => 'field',
                            'key' => 'nome',
                            'label' => 'Nome',
                            'depth' => 2,
                            'children' => [],
                            'value' => 'Maria',
                            'meta' => ['formatted_value' => 'Maria'],
                        ],
                        [
                            'type' => 'field',
                            'key' => 'perfil',
                            'label' => 'Perfil',
                            'depth' => 2,
                            'children' => [],
                            'value' => 'Admin',
                            'meta' => ['formatted_value' => 'Admin'],
                        ],
                    ],
                    'value' => null,
                    'meta' => [],
                ],
            ],
            'value' => null,
            'meta' => [
                'columns' => ['nome', 'perfil'],
            ],
        ]);

        $document = $layout['document'];

        $this->assertSame('table', $document['component']);
        $this->assertSame([
            ['key' => 'nome', 'label' => 'Nome'],
            ['key' => 'perfil', 'label' => 'Perfil'],
        ], $document['headers']);
        $this->assertCount(1, $document['rows']);
        $this->assertSame('Maria', $document['rows'][0]['cells'][0]['value']);
        $this->assertSame('Admin', $document['rows'][0]['cells'][1]['value']);
    }

    public function test_build_transforms_simple_list_into_badges_or_bullets(): void
    {
        $builder = new DocumentLayoutBuilder();

        $layout = $builder->build([
            'type' => 'list',
            'key' => 'tags',
            'label' => 'Tags',
            'depth' => 0,
            'children' => [
                [
                    'type' => 'field',
                    'key' => '0',
                    'label' => 'Item 1',
                    'depth' => 1,
                    'children' => [],
                    'value' => true,
                    'meta' => [
                        'formatted_value' => 'Sim',
                    ],
                ],
            ],
            'value' => [true],
            'meta' => [],
        ]);

        $document = $layout['document'];

        $this->assertSame('list', $document['component']);
        $this->assertCount(1, $document['items']);
        $this->assertSame('Sim', $document['items'][0]['value']);
        $this->assertSame('badges', $document['meta']['presentation']);
        $this->assertFalse($document['items'][0]['display_label']);
    }

    public function test_build_falls_back_from_invalid_table_to_list(): void
    {
        $builder = new DocumentLayoutBuilder();

        $layout = $builder->build([
            'type' => 'table',
            'key' => 'usuarios',
            'label' => 'Usuarios',
            'depth' => 0,
            'children' => [
                [
                    'type' => 'section',
                    'key' => '0',
                    'label' => 'Item 1',
                    'depth' => 1,
                    'children' => [
                        [
                            'type' => 'section',
                            'key' => 'nome',
                            'label' => 'Nome',
                            'depth' => 2,
                            'children' => [],
                            'value' => null,
                            'meta' => [],
                        ],
                    ],
                    'value' => null,
                    'meta' => [],
                ],
            ],
            'value' => null,
            'meta' => [
                'columns' => ['nome'],
            ],
        ]);

        $document = $layout['document'];

        $this->assertSame('list', $document['component']);
        $this->assertTrue($document['meta']['fallback']);
        $this->assertSame('table', $document['meta']['fallback_from']);
    }

    public function test_build_extracts_summary_fields_from_section_with_nested_content(): void
    {
        $builder = new DocumentLayoutBuilder();

        $layout = $builder->build([
            'type' => 'section',
            'key' => 'financeiro',
            'label' => 'Financeiro',
            'depth' => 2,
            'children' => [
                [
                    'type' => 'field',
                    'key' => 'saldo',
                    'label' => 'Saldo',
                    'depth' => 3,
                    'children' => [],
                    'value' => 45890.55,
                    'meta' => ['formatted_value' => '45890.55'],
                ],
                [
                    'type' => 'field',
                    'key' => 'inadimplente',
                    'label' => 'Inadimplente',
                    'depth' => 3,
                    'children' => [],
                    'value' => false,
                    'meta' => ['formatted_value' => 'Não'],
                ],
                [
                    'type' => 'table',
                    'key' => 'faturas',
                    'label' => 'Faturas',
                    'depth' => 3,
                    'children' => [],
                    'value' => null,
                    'meta' => ['columns' => ['numero', 'valor']],
                ],
            ],
            'value' => null,
            'meta' => [],
        ]);

        $document = $layout['document'];

        $this->assertSame('section', $document['component']);
        $this->assertCount(2, $document['summary_fields']);
        $this->assertSame('Saldo', $document['summary_fields'][0]['label']);
        $this->assertCount(1, $document['children']);
        $this->assertSame('table', $document['children'][0]['component']);
        $this->assertSame('summary', $document['meta']['presentation']);
    }

    public function test_build_transforms_table_with_nested_array_columns_into_grouped_records(): void
    {
        $builder = new DocumentLayoutBuilder();

        $layout = $builder->build([
            'type' => 'table',
            'key' => 'faturas',
            'label' => 'Faturas',
            'depth' => 0,
            'children' => [
                [
                    'type' => 'section',
                    'key' => '0',
                    'label' => 'Item 1',
                    'depth' => 1,
                    'children' => [
                        [
                            'type' => 'field',
                            'key' => 'razao_social',
                            'label' => 'Razao Social',
                            'depth' => 2,
                            'children' => [],
                            'value' => 'AUTO POSTO TESTE LTDA',
                            'meta' => ['formatted_value' => 'AUTO POSTO TESTE LTDA'],
                        ],
                        [
                            'type' => 'field',
                            'key' => 'valor_total',
                            'label' => 'Valor Total',
                            'depth' => 2,
                            'children' => [],
                            'value' => 50784.68,
                            'meta' => ['formatted_value' => '50784.68'],
                        ],
                        [
                            'type' => 'table',
                            'key' => 'docs',
                            'label' => 'Docs',
                            'depth' => 2,
                            'children' => [
                                [
                                    'type' => 'section',
                                    'key' => '0',
                                    'label' => 'Item 1',
                                    'depth' => 3,
                                    'children' => [
                                        [
                                            'type' => 'field',
                                            'key' => 'id_transportadora',
                                            'label' => 'Id Transportadora',
                                            'depth' => 4,
                                            'children' => [],
                                            'value' => 2221,
                                            'meta' => ['formatted_value' => '2221'],
                                        ],
                                        [
                                            'type' => 'field',
                                            'key' => 'razao_social',
                                            'label' => 'Razao Social',
                                            'depth' => 4,
                                            'children' => [],
                                            'value' => 'BELLUNO LOGISTICA',
                                            'meta' => ['formatted_value' => 'BELLUNO LOGISTICA'],
                                        ],
                                    ],
                                    'value' => null,
                                    'meta' => ['row_index' => 0],
                                ],
                            ],
                            'value' => null,
                            'meta' => ['columns' => ['id_transportadora', 'razao_social']],
                        ],
                    ],
                    'value' => null,
                    'meta' => ['row_index' => 0],
                ],
                [
                    'type' => 'section',
                    'key' => '1',
                    'label' => 'Item 2',
                    'depth' => 1,
                    'children' => [
                        [
                            'type' => 'field',
                            'key' => 'razao_social',
                            'label' => 'Razao Social',
                            'depth' => 2,
                            'children' => [],
                            'value' => 'AUTO POSTO SEGUNDO LTDA',
                            'meta' => ['formatted_value' => 'AUTO POSTO SEGUNDO LTDA'],
                        ],
                        [
                            'type' => 'field',
                            'key' => 'valor_total',
                            'label' => 'Valor Total',
                            'depth' => 2,
                            'children' => [],
                            'value' => 1000,
                            'meta' => ['formatted_value' => '1000'],
                        ],
                        [
                            'type' => 'table',
                            'key' => 'docs',
                            'label' => 'Docs',
                            'depth' => 2,
                            'children' => [],
                            'value' => null,
                            'meta' => ['columns' => ['id_transportadora', 'razao_social']],
                        ],
                    ],
                    'value' => null,
                    'meta' => ['row_index' => 1],
                ],
            ],
            'value' => null,
            'meta' => [
                'columns' => ['docs', 'razao_social', 'valor_total'],
            ],
        ]);

        $document = $layout['document'];

        $this->assertSame('list', $document['component']);
        $this->assertSame('grouped-records', $document['meta']['presentation']);
        $this->assertFalse($document['meta']['fallback']);
        $this->assertSame('AUTO POSTO TESTE LTDA', $document['items'][0]['label']);
        $this->assertTrue($document['items'][0]['display_label']);
        $this->assertSame('Valor Total', $document['items'][0]['summary_fields'][0]['label']);
        $this->assertSame('table', $document['items'][0]['children'][0]['component']);
        $this->assertTrue($document['items'][1]['meta']['page_break_before']);
    }

    public function test_build_transforms_mixed_array_with_dominant_simple_object_shape_into_table_and_summary(): void
    {
        $builder = new DocumentLayoutBuilder();

        $layout = $builder->build([
            'type' => 'section',
            'key' => 'root',
            'label' => 'Consulta de Entregas',
            'depth' => 0,
            'children' => [
                [
                    'type' => 'section',
                    'key' => '0',
                    'label' => 'Item 1',
                    'depth' => 1,
                    'children' => [
                        [
                            'type' => 'field',
                            'key' => 'inpasa',
                            'label' => 'Inpasa',
                            'depth' => 2,
                            'children' => [],
                            'value' => '29316596000620',
                            'meta' => ['formatted_value' => '29316596000620'],
                        ],
                        [
                            'type' => 'field',
                            'key' => 'nome_inpasa',
                            'label' => 'Nome Inpasa',
                            'depth' => 2,
                            'children' => [],
                            'value' => 'INPASA AGROINDUSTRIAL S/A',
                            'meta' => ['formatted_value' => 'INPASA AGROINDUSTRIAL S/A'],
                        ],
                        [
                            'type' => 'field',
                            'key' => 'data_entrega',
                            'label' => 'Data Entrega',
                            'depth' => 2,
                            'children' => [],
                            'value' => '06/02/2025',
                            'meta' => ['formatted_value' => '06/02/2025'],
                        ],
                        [
                            'type' => 'field',
                            'key' => 'quantidade',
                            'label' => 'Quantidade',
                            'depth' => 2,
                            'children' => [],
                            'value' => '1',
                            'meta' => ['formatted_value' => '1'],
                        ],
                    ],
                    'value' => null,
                    'meta' => [],
                ],
                [
                    'type' => 'section',
                    'key' => '1',
                    'label' => 'Item 2',
                    'depth' => 1,
                    'children' => [
                        [
                            'type' => 'field',
                            'key' => 'inpasa',
                            'label' => 'Inpasa',
                            'depth' => 2,
                            'children' => [],
                            'value' => '29316596000115',
                            'meta' => ['formatted_value' => '29316596000115'],
                        ],
                        [
                            'type' => 'field',
                            'key' => 'nome_inpasa',
                            'label' => 'Nome Inpasa',
                            'depth' => 2,
                            'children' => [],
                            'value' => 'INPASA AGROINDUSTRIAL S/A',
                            'meta' => ['formatted_value' => 'INPASA AGROINDUSTRIAL S/A'],
                        ],
                        [
                            'type' => 'field',
                            'key' => 'data_entrega',
                            'label' => 'Data Entrega',
                            'depth' => 2,
                            'children' => [],
                            'value' => '28/03/2025',
                            'meta' => ['formatted_value' => '28/03/2025'],
                        ],
                        [
                            'type' => 'field',
                            'key' => 'quantidade',
                            'label' => 'Quantidade',
                            'depth' => 2,
                            'children' => [],
                            'value' => '4',
                            'meta' => ['formatted_value' => '4'],
                        ],
                    ],
                    'value' => null,
                    'meta' => [],
                ],
                [
                    'type' => 'section',
                    'key' => '2',
                    'label' => 'Item 3',
                    'depth' => 1,
                    'children' => [
                        [
                            'type' => 'field',
                            'key' => 'paginacao',
                            'label' => 'Paginacao',
                            'depth' => 2,
                            'children' => [],
                            'value' => '1',
                            'meta' => ['formatted_value' => '1'],
                        ],
                    ],
                    'value' => null,
                    'meta' => [],
                ],
                [
                    'type' => 'section',
                    'key' => '3',
                    'label' => 'Item 4',
                    'depth' => 1,
                    'children' => [
                        [
                            'type' => 'field',
                            'key' => 'quantidadeTotal',
                            'label' => 'Quantidade Total',
                            'depth' => 2,
                            'children' => [],
                            'value' => '97',
                            'meta' => ['formatted_value' => '97'],
                        ],
                    ],
                    'value' => null,
                    'meta' => [],
                ],
            ],
            'value' => null,
            'meta' => ['classification' => 'mixed_array'],
        ], [
            'title' => 'Consulta de Entregas',
        ]);

        $document = $layout['document'];

        $this->assertSame('section', $document['component']);
        $this->assertCount(2, $layout['blocks']);
        $this->assertSame('table', $layout['blocks'][0]['component']);
        $this->assertSame('details', $layout['blocks'][1]['component']);
        $this->assertSame('', $layout['blocks'][0]['label']);
        $this->assertSame('Inpasa', $layout['blocks'][0]['headers'][0]['label']);
        $this->assertSame('Nome Inpasa', $layout['blocks'][0]['headers'][1]['label']);
        $this->assertSame('06/02/2025', $layout['blocks'][0]['rows'][0]['cells'][2]['value']);
        $this->assertSame('Quantidade Total', $layout['blocks'][1]['fields'][1]['label']);
        $this->assertSame('97', $layout['blocks'][1]['fields'][1]['value']);
    }

    public function test_build_marks_totals_details_with_totals_presentation(): void
    {
        $builder = new DocumentLayoutBuilder();

        $layout = $builder->build([
            'type' => 'section',
            'key' => 'totals',
            'label' => 'Totals',
            'depth' => 0,
            'children' => [
                [
                    'type' => 'field',
                    'key' => 'documents_count',
                    'label' => 'Documents Count',
                    'depth' => 1,
                    'children' => [],
                    'value' => '20',
                    'meta' => ['formatted_value' => '20'],
                ],
                [
                    'type' => 'field',
                    'key' => 'total_amount',
                    'label' => 'Total Amount',
                    'depth' => 1,
                    'children' => [],
                    'value' => '27.359,51',
                    'meta' => ['formatted_value' => '27.359,51'],
                ],
                [
                    'type' => 'field',
                    'key' => 'total_amount_extenso',
                    'label' => 'Total Amount Extenso',
                    'depth' => 1,
                    'children' => [],
                    'value' => 'VINTE E SETE MIL...',
                    'meta' => ['formatted_value' => 'VINTE E SETE MIL...'],
                ],
            ],
            'value' => null,
            'meta' => [],
        ]);

        $document = $layout['document'];

        $this->assertSame('details', $document['component']);
        $this->assertSame('totals', $document['meta']['presentation']);
    }

    public function test_build_transforms_mixed_array_section_into_mixed_list(): void
    {
        $builder = new DocumentLayoutBuilder();

        $layout = $builder->build([
            'type' => 'section',
            'key' => 'eventos',
            'label' => 'Eventos',
            'depth' => 2,
            'children' => [
                [
                    'type' => 'field',
                    'key' => '0',
                    'label' => 'Item 1',
                    'depth' => 3,
                    'children' => [],
                    'value' => 'evento manual',
                    'meta' => ['formatted_value' => 'evento manual'],
                ],
                [
                    'type' => 'section',
                    'key' => '1',
                    'label' => 'Item 2',
                    'depth' => 3,
                    'children' => [
                        [
                            'type' => 'field',
                            'key' => 'tipo',
                            'label' => 'Tipo',
                            'depth' => 4,
                            'children' => [],
                            'value' => 'erro',
                            'meta' => ['formatted_value' => 'erro'],
                        ],
                    ],
                    'value' => null,
                    'meta' => [],
                ],
            ],
            'value' => null,
            'meta' => ['classification' => 'mixed_array'],
        ]);

        $document = $layout['document'];

        $this->assertSame('list', $document['component']);
        $this->assertSame('mixed', $document['meta']['presentation']);
        $this->assertFalse($document['items'][0]['display_label']);
        $this->assertSame('evento manual', $document['items'][0]['value']);
    }
}
