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
            'header' => [
                'report_type' => 'Fatura',
                'report' => [
                    'product' => 'Frete',
                    'number' => '505023',
                    'issue_date' => '2025-08-20',
                ],
                'company' => [
                    'name' => 'Empresa XPTO',
                ],
            ],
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
                    'component' => 'details',
                    'key' => 'totals',
                    'label' => 'Totais',
                    'depth' => 1,
                    'fields' => [
                        [
                            'key' => 'documents_count',
                            'label' => 'Documents Count',
                            'value' => '20',
                            'raw_value' => 20,
                            'component' => 'field',
                        ],
                        [
                            'key' => 'total_amount',
                            'label' => 'Total Amount',
                            'value' => '27.359,51',
                            'raw_value' => 27359.51,
                            'component' => 'field',
                        ],
                        [
                            'key' => 'total_amount_extenso',
                            'label' => 'Total Amount Extenso',
                            'value' => 'VINTE E SETE MIL E TREZENTOS...',
                            'raw_value' => 'VINTE E SETE MIL E TREZENTOS...',
                            'component' => 'field',
                        ],
                    ],
                    'meta' => ['presentation' => 'totals'],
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
                [
                    'component' => 'list',
                    'key' => 'faturas',
                    'label' => 'Faturas',
                    'depth' => 1,
                    'items' => [
                        [
                            'component' => 'section',
                            'key' => '0',
                            'label' => 'Item 1',
                            'depth' => 2,
                            'display_label' => false,
                            'summary_fields' => [
                                [
                                    'key' => 'valor_total',
                                    'label' => 'Valor Total',
                                    'value' => '50784.68',
                                    'raw_value' => 50784.68,
                                    'component' => 'field',
                                ],
                            ],
                            'children' => [
                                [
                                    'component' => 'details',
                                    'key' => 'despesas',
                                    'label' => 'Despesas',
                                    'depth' => 3,
                                    'fields' => [
                                        [
                                            'key' => 'descricao',
                                            'label' => 'Descricao',
                                            'value' => 'taxa',
                                            'raw_value' => 'taxa',
                                            'component' => 'field',
                                        ],
                                    ],
                                    'meta' => [],
                                ],
                            ],
                            'meta' => ['presentation' => 'default'],
                        ],
                    ],
                    'meta' => ['fallback' => false, 'presentation' => 'grouped-records'],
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
        $this->assertStringContainsString('Despesas', $html);
        $this->assertStringContainsString('Emitido em 09/04/2026 10:30:00', $html);
        $this->assertStringContainsString('<strong>Produto:</strong>Frete', $html);
        $this->assertStringContainsString('<strong>Número:</strong>505023', $html);
        $this->assertStringContainsString('<strong>Emissão:</strong>20/08/2025', $html);
        $this->assertStringContainsString('APROMS ASSOCIAÇÃO DOS POSTOS DE COMBUSTÍVEIS', $html);
        $this->assertStringContainsString('document-letterhead', $html);
        $this->assertStringContainsString('document-footer', $html);
        $this->assertStringContainsString('data:image/png;base64,', $html);
        $this->assertStringContainsString('table-wrapper', $html);
        $this->assertStringContainsString('details-grid', $html);
        $this->assertStringContainsString('details-block--totals', $html);
        $this->assertStringContainsString('section-summary', $html);
        $this->assertStringContainsString('list-badges', $html);
        $this->assertStringContainsString('list-items--grouped-records', $html);
        $this->assertStringNotContainsString('Blocos', $html);
        $this->assertStringNotContainsString('Ocultar vazios', $html);
        $this->assertStringNotContainsString('>Item 1<', $html);
        $this->assertStringNotContainsString('Fallback', $html);
    }
}
