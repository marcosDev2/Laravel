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
        ]);

        $this->assertSame('Resumo', $layout['title']);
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
