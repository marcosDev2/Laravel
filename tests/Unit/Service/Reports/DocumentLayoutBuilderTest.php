<?php

namespace Tests\Unit\Service\Reports;

use App\Services\Reports\DocumentLayoutBuilder;
use PHPUnit\Framework\TestCase;

class DocumentLayoutBuilderTest extends TestCase
{
    public function test_build_transforms_section_into_render_ready_structure(): void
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
        $this->assertSame('section', $layout['document']['component']);
        $this->assertCount(1, $layout['blocks']);
        $this->assertSame('field', $layout['blocks'][0]['component']);
        $this->assertSame('Empresa XPTO', $layout['blocks'][0]['value']);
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

    public function test_build_transforms_list_items_with_formatted_values(): void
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
}
