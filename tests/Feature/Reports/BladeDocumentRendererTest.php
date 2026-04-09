<?php

namespace Tests\Feature\Reports;

use App\Services\Reports\BladeDocumentRenderer;
use Tests\TestCase;

class BladeDocumentRendererTest extends TestCase
{
    public function test_render_outputs_recursive_html_for_sections_tables_lists_and_details(): void
    {
        $renderer = new BladeDocumentRenderer();

        $html = $renderer->render([
            'title' => 'Resumo Consolidado',
            'subtitle' => 'Cliente e Operações',
            'generated_at' => '09/04/2026 10:30:00',
            'blocks' => [
                [
                    'component' => 'details',
                    'key' => 'dados_basicos',
                    'label' => 'Dados Básicos',
                    'depth' => 1,
                    'fields' => [
                        [
                            'key' => 'nome',
                            'label' => 'Nome',
                            'value' => 'Empresa XPTO',
                            'raw_value' => 'Empresa XPTO',
                            'component' => 'field',
                        ],
                    ],
                    'meta' => [],
                ],
                [
                    'component' => 'section',
                    'key' => 'financeiro',
                    'label' => 'Financeiro',
                    'depth' => 1,
                    'summary_fields' => [
                        [
                            'key' => 'saldo',
                            'label' => 'Saldo',
                            'value' => '45890.55',
                            'raw_value' => 45890.55,
                            'component' => 'field',
                        ],
                    ],
                    'children' => [
                        [
                            'component' => 'table',
                            'key' => 'faturas',
                            'label' => 'Faturas',
                            'depth' => 2,
                            'headers' => [
                                ['key' => 'numero', 'label' => 'Número'],
                                ['key' => 'valor', 'label' => 'Valor'],
                            ],
                            'rows' => [
                                [
                                    'key' => '0',
                                    'label' => 'Item 1',
                                    'depth' => 3,
                                    'cells' => [
                                        ['key' => 'numero', 'label' => 'Número', 'value' => 'FAT-001', 'raw_value' => 'FAT-001', 'component' => 'field'],
                                        ['key' => 'valor', 'label' => 'Valor', 'value' => '15000', 'raw_value' => 15000, 'component' => 'field'],
                                    ],
                                    'meta' => [],
                                ],
                            ],
                            'meta' => ['fallback' => false],
                        ],
                    ],
                    'meta' => ['presentation' => 'summary'],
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
                    'meta' => ['fallback' => false, 'presentation' => 'badges'],
                ],
            ],
            'meta' => [
                'hide_empty' => false,
            ],
        ]);

        $this->assertStringContainsString('Resumo Consolidado', $html);
        $this->assertStringContainsString('Cliente e Operações', $html);
        $this->assertStringContainsString('Empresa XPTO', $html);
        $this->assertStringContainsString('Dados Básicos', $html);
        $this->assertStringContainsString('Financeiro', $html);
        $this->assertStringContainsString('FAT-001', $html);
        $this->assertStringContainsString('Premium', $html);
        $this->assertStringContainsString('table-wrapper', $html);
        $this->assertStringContainsString('details-grid', $html);
        $this->assertStringContainsString('section-summary', $html);
        $this->assertStringContainsString('list-badges', $html);
    }
}
