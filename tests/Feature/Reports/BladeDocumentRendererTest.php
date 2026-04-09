<?php

namespace Tests\Feature\Reports;

use App\Services\Reports\BladeDocumentRenderer;
use Tests\TestCase;

class BladeDocumentRendererTest extends TestCase
{
    public function test_render_outputs_recursive_html_for_sections_tables_and_lists(): void
    {
        $renderer = new BladeDocumentRenderer();

        $html = $renderer->render([
            'title' => 'Resumo Consolidado',
            'subtitle' => 'Cliente e Operações',
            'generated_at' => '09/04/2026 10:30:00',
            'blocks' => [
                [
                    'component' => 'section',
                    'key' => 'cliente',
                    'label' => 'Cliente',
                    'depth' => 1,
                    'children' => [
                        [
                            'component' => 'field',
                            'key' => 'nome',
                            'label' => 'Nome',
                            'depth' => 2,
                            'value' => 'Empresa XPTO',
                            'raw_value' => 'Empresa XPTO',
                            'meta' => [],
                        ],
                    ],
                    'meta' => [],
                ],
                [
                    'component' => 'table',
                    'key' => 'usuarios',
                    'label' => 'Usuários',
                    'depth' => 1,
                    'headers' => [
                        ['key' => 'nome', 'label' => 'Nome'],
                        ['key' => 'perfil', 'label' => 'Perfil'],
                    ],
                    'rows' => [
                        [
                            'key' => '0',
                            'label' => 'Item 1',
                            'depth' => 2,
                            'cells' => [
                                ['key' => 'nome', 'label' => 'Nome', 'value' => 'Maria', 'raw_value' => 'Maria', 'component' => 'field'],
                                ['key' => 'perfil', 'label' => 'Perfil', 'value' => 'Admin', 'raw_value' => 'Admin', 'component' => 'field'],
                            ],
                            'meta' => [],
                        ],
                    ],
                    'meta' => ['fallback' => false],
                ],
                [
                    'component' => 'list',
                    'key' => 'tags',
                    'label' => 'Tags',
                    'depth' => 1,
                    'items' => [
                        [
                            'component' => 'field',
                            'key' => '0',
                            'label' => 'Item 1',
                            'depth' => 2,
                            'value' => 'Premium',
                            'raw_value' => 'Premium',
                            'meta' => [],
                        ],
                    ],
                    'meta' => ['fallback' => false],
                ],
            ],
            'meta' => [
                'hide_empty' => false,
            ],
        ]);

        $this->assertStringContainsString('Resumo Consolidado', $html);
        $this->assertStringContainsString('Cliente e Operações', $html);
        $this->assertStringContainsString('Empresa XPTO', $html);
        $this->assertStringContainsString('Usuários', $html);
        $this->assertStringContainsString('Maria', $html);
        $this->assertStringContainsString('Premium', $html);
        $this->assertStringContainsString('table-wrapper', $html);
        $this->assertStringContainsString('list-items', $html);
    }
}
