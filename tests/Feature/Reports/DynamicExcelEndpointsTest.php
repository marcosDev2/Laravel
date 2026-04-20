<?php

namespace Tests\Feature\Reports;

use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class DynamicExcelEndpointsTest extends TestCase
{
    public function test_export_sync_with_simple_json_returns_xlsx(): void
    {
        $response = $this->postJson('/api/reports/dynamic-json/excel/export', [
            'document' => [
                'mode' => 'sync',
                'filename' => 'clientes.xlsx',
                'title' => 'Relatorio de Faturas',
                'subtitle' => 'Teste com payload real',
            ],
            'export' => [
                'strategy' => 'flatten',
            ],
            'payload' => [
                'cliente' => [
                    'nome' => 'Empresa XPTO',
                    'cidade' => 'Cuiaba',
                ],
            ],
        ]);

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->assertHeader('Content-Disposition', 'attachment; filename="clientes.xlsx"');

        $workbook = $this->loadWorkbookFromBinary($response->getContent());
        $sheet = $workbook->getSheetByName('Root');

        $this->assertNotNull($sheet);
        $headingRow = $this->findHeadingRow($sheet, 'cliente.nome');
        $this->assertSheetContainsValue($sheet, 'EMPRESA XPTO');
        $this->assertSheetContainsValue($sheet, 'RELATORIO DE FATURAS');
        $this->assertSheetContainsValue($sheet, 'Teste com payload real');
        $this->assertSame('cliente.nome', $sheet->getCell([$this->columnIndex('A'), $headingRow])->getValue());
        $this->assertSame('cliente.cidade', $sheet->getCell([$this->columnIndex('B'), $headingRow])->getValue());
        $this->assertSame('Empresa XPTO', $sheet->getCell([$this->columnIndex('A'), $headingRow + 1])->getValue());
        $this->assertSame('Cuiaba', $sheet->getCell([$this->columnIndex('B'), $headingRow + 1])->getValue());
    }

    public function test_export_sync_with_nested_json_returns_flattened_columns(): void
    {
        $response = $this->postJson('/api/reports/dynamic-json/excel/export', [
            'document' => [
                'mode' => 'sync',
                'filename' => 'empresa-aninhada.xlsx',
            ],
            'export' => [
                'strategy' => 'flatten',
            ],
            'payload' => [
                'empresa' => [
                    'nome' => 'Empresa XPTO',
                    'endereco' => [
                        'cidade' => 'Cuiaba',
                        'estado' => 'MT',
                    ],
                    'tags' => ['vip', 'premium'],
                ],
            ],
        ]);

        $response->assertOk();

        $workbook = $this->loadWorkbookFromBinary($response->getContent());
        $sheet = $workbook->getSheetByName('Root');

        $this->assertNotNull($sheet);
        $headingRow = $this->findHeadingRow($sheet, 'empresa.nome');
        $this->assertSame(
            ['empresa.nome', 'empresa.endereco.cidade', 'empresa.endereco.estado', 'empresa.tags'],
            $this->headingRowValues($sheet, $headingRow, 4),
        );
        $this->assertSame('Empresa XPTO', $sheet->getCell([$this->columnIndex('A'), $headingRow + 1])->getValue());
        $this->assertSame('Cuiaba', $sheet->getCell([$this->columnIndex('B'), $headingRow + 1])->getValue());
        $this->assertSame('MT', $sheet->getCell([$this->columnIndex('C'), $headingRow + 1])->getValue());
        $this->assertSame('vip; premium', $sheet->getCell([$this->columnIndex('D'), $headingRow + 1])->getValue());
    }

    public function test_export_sync_with_explode_returns_multiple_rows_with_parent_context(): void
    {
        $response = $this->postJson('/api/reports/dynamic-json/excel/export', [
            'document' => [
                'mode' => 'sync',
                'filename' => 'empresa-contatos.xlsx',
            ],
            'export' => [
                'strategy' => 'explode',
                'explode_paths' => ['empresa.contatos'],
            ],
            'payload' => [
                'empresa' => [
                    'nome' => 'Empresa XPTO',
                    'contatos' => [
                        ['nome' => 'Maria', 'cargo' => 'Financeiro'],
                        ['nome' => 'Joao', 'cargo' => 'Operacoes'],
                    ],
                ],
            ],
        ]);

        $response->assertOk();

        $workbook = $this->loadWorkbookFromBinary($response->getContent());
        $sheet = $workbook->getSheetByName('empresa contatos');

        $this->assertNotNull($sheet);
        $headingRow = $this->findHeadingRow($sheet, 'empresa.nome');
        $this->assertSame(
            ['empresa.nome', 'empresa.contatos.nome', 'empresa.contatos.cargo'],
            $this->headingRowValues($sheet, $headingRow, 3),
        );
        $this->assertSame(['Empresa XPTO', 'Maria', 'Financeiro'], $this->dataRowValues($sheet, $headingRow + 1, 3));
        $this->assertSame(['Empresa XPTO', 'Joao', 'Operacoes'], $this->dataRowValues($sheet, $headingRow + 2, 3));
    }

    public function test_export_sync_with_complex_nested_json_can_explode_nested_docs_with_full_context(): void
    {
        $response = $this->postJson('/api/reports/dynamic-json/excel/export', [
            'document' => [
                'mode' => 'sync',
                'filename' => 'relatorio-faturas.xlsx',
                'title' => 'Relatorio de Faturas',
                'subtitle' => 'Teste com payload real',
            ],
            'export' => [
                'strategy' => 'explode',
                'explode_paths' => ['faturas.docs'],
            ],
            'payload' => [
                'id_posto' => 4,
                'cpf_cnpj_posto' => '03357977000159',
                'razao_social' => 'AUTO POSTO ENTRE RIOS LTDA',
                'status_fat_posto' => 'E',
                'parcial' => false,
                'data_ult_pagamento' => null,
                'faturas' => [
                    [
                        'id_fat_posto' => 519486,
                        'data_fat_posto' => '2026-03-30',
                        'data_vencimento' => '2026-04-01',
                        'valor_pendente' => 50784.68,
                        'valor_total' => 50784.68,
                        'docs' => [
                            [
                                'id_transportadora' => 2221,
                                'razao_social' => 'BELLUNO LOGISTICA E TRANSPORTES LTDA',
                            ],
                            [
                                'id_transportadora' => 1541,
                                'razao_social' => 'TRANSPORTADORA RODOMASTER - CAMPO MOURAO',
                            ],
                        ],
                    ],
                ],
                'valor_total' => 50784.68,
                'valor_pendente' => 50784.68,
                'qtdTransportadoras' => 2,
            ],
        ]);

        $response->assertOk();

        $workbook = $this->loadWorkbookFromBinary($response->getContent());
        $sheet = $workbook->getSheetByName('faturas docs');

        $this->assertNotNull($sheet);
        $this->assertSheetContainsValue($sheet, 'AUTO POSTO ENTRE RIOS LTDA');
        $this->assertSheetContainsValue($sheet, 'RELATORIO DE FATURAS');
        $headingRow = $this->findHeadingRow($sheet, 'id_posto');
        $firstRow = $this->rowValuesByHeading($sheet, $headingRow, $headingRow + 1);
        $secondRow = $this->rowValuesByHeading($sheet, $headingRow, $headingRow + 2);

        $this->assertSame(4, $firstRow['id_posto']);
        $this->assertSame('03357977000159', $firstRow['cpf_cnpj_posto']);
        $this->assertSame('AUTO POSTO ENTRE RIOS LTDA', $firstRow['razao_social']);
        $this->assertSame(519486, $firstRow['faturas.id_fat_posto']);
        $this->assertSame('2026-03-30', $firstRow['faturas.data_fat_posto']);
        $this->assertSame('2026-04-01', $firstRow['faturas.data_vencimento']);
        $this->assertSame(2221, $firstRow['faturas.docs.id_transportadora']);
        $this->assertSame('BELLUNO LOGISTICA E TRANSPORTES LTDA', $firstRow['faturas.docs.razao_social']);

        $this->assertSame(4, $secondRow['id_posto']);
        $this->assertSame(519486, $secondRow['faturas.id_fat_posto']);
        $this->assertSame(1541, $secondRow['faturas.docs.id_transportadora']);
        $this->assertSame('TRANSPORTADORA RODOMASTER - CAMPO MOURAO', $secondRow['faturas.docs.razao_social']);
    }

    public function test_export_sync_with_multi_sheet_creates_root_and_derived_tabs(): void
    {
        $response = $this->postJson('/api/reports/dynamic-json/excel/export', [
            'document' => [
                'mode' => 'sync',
                'filename' => 'empresa-multiplas-abas.xlsx',
            ],
            'export' => [
                'strategy' => 'multi_sheet',
            ],
            'payload' => [
                'empresa' => [
                    'nome' => 'Empresa XPTO',
                    'contatos' => [
                        ['nome' => 'Maria', 'cargo' => 'Financeiro'],
                    ],
                    'contratos' => [
                        ['numero' => 'CTR-01', 'status' => 'ativo'],
                    ],
                ],
            ],
        ]);

        $response->assertOk();

        $workbook = $this->loadWorkbookFromBinary($response->getContent());

        $this->assertSame(
            ['Root', 'empresa contatos', 'empresa contratos'],
            $workbook->getSheetNames(),
        );

        $contactsSheet = $workbook->getSheetByName('empresa contatos');
        $contractsSheet = $workbook->getSheetByName('empresa contratos');

        $this->assertNotNull($contactsSheet);
        $this->assertNotNull($contractsSheet);
        $contactsHeadingRow = $this->findHeadingRow($contactsSheet, 'empresa.nome');
        $contractsHeadingRow = $this->findHeadingRow($contractsSheet, 'empresa.nome');
        $this->assertSame(
            ['empresa.nome', 'empresa.contatos.nome', 'empresa.contatos.cargo'],
            $this->headingRowValues($contactsSheet, $contactsHeadingRow, 3),
        );
        $this->assertSame(
            ['empresa.nome', 'empresa.contratos.numero', 'empresa.contratos.status'],
            $this->headingRowValues($contractsSheet, $contractsHeadingRow, 3),
        );
    }

    public function test_export_returns_validation_error_for_invalid_json_payload(): void
    {
        $response = $this->postJson('/api/reports/dynamic-json/excel/export', [
            'document' => [
                'mode' => 'sync',
                'filename' => 'relatorio.xlsx',
            ],
            'payload' => '{"cliente": {"nome": "Empresa XPTO",}',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['payload']);

        $this->assertSame(
            'O campo payload deve ser um JSON válido.',
            $response->json('errors.payload.0'),
        );
    }

    public function test_export_rejects_non_sync_mode_while_http_contract_is_sync_only(): void
    {
        $response = $this->postJson('/api/reports/dynamic-json/excel/export', [
            'document' => [
                'mode' => 'async',
                'filename' => 'relatorio.xlsx',
            ],
            'payload' => [
                'cliente' => [
                    'nome' => 'Empresa XPTO',
                ],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['document.mode']);

        $this->assertSame(
            'O modo do documento deve ser sync.',
            $response->json('errors')['document.mode'][0] ?? null,
        );
    }

    public function test_export_returns_validation_error_for_invalid_explode_path(): void
    {
        $response = $this->postJson('/api/reports/dynamic-json/excel/export', [
            'document' => [
                'mode' => 'sync',
                'filename' => 'relatorio.xlsx',
            ],
            'export' => [
                'strategy' => 'explode',
                'explode_paths' => ['empresa.inexistente'],
            ],
            'payload' => [
                'empresa' => [
                    'nome' => 'Empresa XPTO',
                    'contatos' => [
                        ['nome' => 'Maria'],
                    ],
                ],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['export']);

        $this->assertSame(
            'Não foi possível localizar o explode path informado no payload.',
            $response->json('errors.export.0'),
        );
    }

    private function loadWorkbookFromBinary(string $binary): \PhpOffice\PhpSpreadsheet\Spreadsheet
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx-test-');
        file_put_contents($path, $binary);

        try {
            return IOFactory::load($path);
        } finally {
            @unlink($path);
        }
    }

    private function headingRowValues(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, int $row, int $columns): array
    {
        return $this->dataRowValues($sheet, $row, $columns);
    }

    private function dataRowValues(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, int $row, int $columns): array
    {
        $values = [];

        for ($column = 1; $column <= $columns; $column++) {
            $values[] = $sheet->getCell([$column, $row])->getValue();
        }

        return $values;
    }

    /**
     * @return array<string, mixed>
     */
    private function rowValuesByHeading(
        \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet,
        int $headingRow,
        int $dataRow,
    ): array {
        $highestColumn = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestColumn());
        $row = [];

        for ($column = 1; $column <= $highestColumn; $column++) {
            $heading = $sheet->getCell([$column, $headingRow])->getValue();

            if (! is_string($heading) || $heading === '') {
                continue;
            }

            $row[$heading] = $sheet->getCell([$column, $dataRow])->getValue();
        }

        return $row;
    }

    private function findHeadingRow(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, string $firstHeading): int
    {
        for ($row = 1; $row <= 40; $row++) {
            if ($sheet->getCell([1, $row])->getValue() === $firstHeading) {
                return $row;
            }
        }

        $this->fail(sprintf('Linha de cabeçalho não encontrada para a coluna "%s".', $firstHeading));
    }

    private function assertSheetContainsValue(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, string $expected): void
    {
        for ($row = 1; $row <= 20; $row++) {
            for ($column = 1; $column <= 8; $column++) {
                if ($sheet->getCell([$column, $row])->getValue() === $expected) {
                    $this->addToAssertionCount(1);

                    return;
                }
            }
        }

        $this->fail(sprintf('Valor "%s" não encontrado no cabeçalho da planilha.', $expected));
    }

    private function columnIndex(string $column): int
    {
        return \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($column);
    }
}
