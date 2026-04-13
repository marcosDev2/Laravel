<?php

namespace Tests\Feature\Reports;

use App\Jobs\GenerateExcelJob;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Mockery;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class DynamicExcelEndpointsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake((string) config('filesystems.default'));
        Cache::flush();
    }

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

    public function test_export_async_returns_job_contract(): void
    {
        $this->app->instance(Dispatcher::class, $this->fakeQueuedDispatcher());

        $response = $this->postJson('/api/reports/dynamic-json/excel/export', [
            'document' => [
                'mode' => 'async',
                'filename' => 'relatorio-assincrono.xlsx',
            ],
            'export' => [
                'strategy' => 'explode',
                'explode_paths' => ['clientes'],
            ],
            'payload' => [
                'clientes' => [
                    ['nome' => 'Empresa XPTO', 'cidade' => 'Cuiaba'],
                    ['nome' => 'Empresa Beta', 'cidade' => 'Sao Paulo'],
                ],
            ],
        ]);

        $jobUuid = (string) $response->json('job_uuid');

        $response->assertAccepted()
            ->assertJsonPath('success', true)
            ->assertJsonPath('mode', 'async')
            ->assertJsonPath('status', 'queued')
            ->assertJsonPath('download_url', null);
        $this->assertNotSame('', $jobUuid);
        $this->assertSame(
            route('reports.dynamic-json.excel.status', ['job_uuid' => $jobUuid]),
            $response->json('status_url'),
        );
    }

    public function test_status_returns_completed_job_with_download_link(): void
    {
        $jobUuid = $this->dispatchAsyncExportAndReturnJobUuid();

        $statusResponse = $this->getJson("/api/reports/dynamic-json/excel/jobs/{$jobUuid}");

        $statusResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('job_uuid', $jobUuid)
            ->assertJsonPath('status', 'completed')
            ->assertJsonPath('strategy', 'explode')
            ->assertJsonPath('download_available', true)
            ->assertJsonPath(
                'download_url',
                route('reports.dynamic-json.excel.download', ['job_uuid' => $jobUuid]),
            );

        $file = $statusResponse->json('file');

        $this->assertIsArray($file);
        $this->assertSame('relatorio-assincrono.xlsx', $file['filename']);
        Storage::disk((string) config('filesystems.default'))->assertExists($file['path']);
    }

    public function test_status_returns_not_found_for_unknown_job(): void
    {
        $response = $this->getJson('/api/reports/dynamic-json/excel/jobs/8ad20ba8-b235-46e8-b1d3-d4c739d63b98');

        $response->assertStatus(404)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Job de exportação JSON para Excel não encontrado.')
            ->assertJsonPath('job_uuid', '8ad20ba8-b235-46e8-b1d3-d4c739d63b98');
    }

    public function test_download_returns_generated_excel_file_for_completed_job(): void
    {
        $jobUuid = $this->dispatchAsyncExportAndReturnJobUuid();

        $downloadResponse = $this->get("/api/reports/dynamic-json/excel/jobs/{$jobUuid}/download");

        $downloadResponse->assertOk();
        $this->assertStringContainsString(
            'relatorio-assincrono.xlsx',
            (string) $downloadResponse->headers->get('content-disposition'),
        );
        $this->assertSame(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $downloadResponse->headers->get('content-type'),
        );
    }

    public function test_download_returns_conflict_when_job_is_processing(): void
    {
        $jobUuid = '27e5b348-03fb-42a8-a32e-2b1a2db7d7fa';
        Cache::put(sprintf('reports.dynamic-json.excel.job.%s', $jobUuid), [
            'job_uuid' => $jobUuid,
            'status' => 'processing',
            'mode' => 'async',
            'created_at' => now()->toIso8601String(),
            'updated_at' => now()->toIso8601String(),
            'expires_at' => now()->addHour()->toIso8601String(),
        ], now()->addHour());

        $response = $this->get("/api/reports/dynamic-json/excel/jobs/{$jobUuid}/download");

        $response->assertStatus(409)
            ->assertJsonPath('success', false)
            ->assertJsonPath('status', 'processing');
    }

    public function test_download_returns_not_found_for_unknown_job(): void
    {
        $response = $this->get('/api/reports/dynamic-json/excel/jobs/8ad20ba8-b235-46e8-b1d3-d4c739d63b98/download');

        $response->assertStatus(404)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Job de exportação JSON para Excel não encontrado.');
    }

    public function test_download_returns_gone_when_artifact_is_expired(): void
    {
        $jobUuid = 'd7f7dcde-8659-4300-b52b-3b5f1ec115a1';
        $path = sprintf('%s/%s/%s', config('reports.dynamic_excel.jobs.storage_directory'), $jobUuid, 'expirado.xlsx');

        Storage::disk((string) config('filesystems.default'))->put($path, 'xlsx-binary');

        Cache::put(sprintf('reports.dynamic-json.excel.job.%s', $jobUuid), [
            'job_uuid' => $jobUuid,
            'status' => 'completed',
            'mode' => 'async',
            'created_at' => now()->subHour()->toIso8601String(),
            'updated_at' => now()->subMinute()->toIso8601String(),
            'expires_at' => now()->subMinute()->toIso8601String(),
            'file' => [
                'disk' => (string) config('filesystems.default'),
                'path' => $path,
                'filename' => 'expirado.xlsx',
                'size_bytes' => 10,
                'mime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'url' => null,
                'expires_at' => now()->subMinute()->toIso8601String(),
            ],
        ], now()->addHour());

        $response = $this->get("/api/reports/dynamic-json/excel/jobs/{$jobUuid}/download");

        $response->assertStatus(410)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'O artefato Excel gerado expirou ou não está mais disponível para download.')
            ->assertJsonPath('status', 'completed');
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

    public function test_export_auto_promotes_to_async_when_heuristic_requires_queue(): void
    {
        $this->app->instance(Dispatcher::class, $this->fakeQueuedDispatcher());

        $response = $this->postJson('/api/reports/dynamic-json/excel/export', [
            'document' => [
                'mode' => 'auto',
                'filename' => 'relatorio-auto.xlsx',
            ],
            'export' => [
                'strategy' => 'auto',
            ],
            'payload' => [
                'clientes' => array_fill(0, 10001, [
                    'nome' => 'Empresa XPTO',
                    'cidade' => 'Cuiaba',
                ]),
            ],
        ]);

        $response->assertAccepted()
            ->assertJsonPath('success', true)
            ->assertJsonPath('mode', 'async')
            ->assertJsonPath('status', 'queued');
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

    public function test_status_preserves_explicit_strategy_in_async_metadata(): void
    {
        $this->app->instance(Dispatcher::class, $this->fakeAsyncDispatcher());

        $response = $this->postJson('/api/reports/dynamic-json/excel/export', [
            'document' => [
                'mode' => 'async',
                'filename' => 'clientes.xlsx',
            ],
            'export' => [
                'strategy' => 'flatten',
            ],
            'payload' => [
                'clientes' => [
                    ['nome' => 'Maria', 'cidade' => 'Cuiaba'],
                    ['nome' => 'Joao', 'cidade' => 'Sao Paulo'],
                ],
            ],
        ]);

        $jobUuid = (string) $response->json('job_uuid');

        $statusResponse = $this->getJson("/api/reports/dynamic-json/excel/jobs/{$jobUuid}");

        $statusResponse->assertOk()
            ->assertJsonPath('job_uuid', $jobUuid)
            ->assertJsonPath('strategy', 'flatten');
    }

    private function fakeAsyncDispatcher(): Dispatcher
    {
        $dispatcher = Mockery::mock(Dispatcher::class);
        $dispatcher->shouldReceive('dispatch')
            ->once()
            ->with(Mockery::type(GenerateExcelJob::class))
            ->andReturnUsing(function (GenerateExcelJob $job) {
                app()->call([$job, 'handle']);

                return $job;
            });

        return $dispatcher;
    }

    private function fakeQueuedDispatcher(): Dispatcher
    {
        $dispatcher = Mockery::mock(Dispatcher::class);
        $dispatcher->shouldReceive('dispatch')
            ->once()
            ->with(Mockery::type(GenerateExcelJob::class))
            ->andReturnUsing(static fn (GenerateExcelJob $job): GenerateExcelJob => $job);

        return $dispatcher;
    }

    private function dispatchAsyncExportAndReturnJobUuid(): string
    {
        $this->app->instance(Dispatcher::class, $this->fakeAsyncDispatcher());

        $response = $this->postJson('/api/reports/dynamic-json/excel/export', [
            'document' => [
                'mode' => 'async',
                'filename' => 'relatorio-assincrono.xlsx',
            ],
            'export' => [
                'strategy' => 'explode',
                'explode_paths' => ['clientes'],
            ],
            'payload' => [
                'clientes' => [
                    ['nome' => 'Empresa XPTO', 'cidade' => 'Cuiaba'],
                    ['nome' => 'Empresa Beta', 'cidade' => 'Sao Paulo'],
                ],
            ],
        ]);

        $response->assertAccepted();

        return (string) $response->json('job_uuid');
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
