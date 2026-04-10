<?php

namespace Tests\Feature\Reports;

use App\Jobs\GenerateExcelJob;
use App\Services\Reports\DynamicExcelJobStore;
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
        $this->assertSame('cliente.nome', $sheet->getCell('A1')->getValue());
        $this->assertSame('cliente.cidade', $sheet->getCell('B1')->getValue());
        $this->assertSame('Empresa XPTO', $sheet->getCell('A2')->getValue());
        $this->assertSame('Cuiaba', $sheet->getCell('B2')->getValue());
    }

    public function test_export_sync_with_nested_json_supports_explode_strategy(): void
    {
        $response = $this->postJson('/api/reports/dynamic-json/excel/export', [
            'document' => [
                'mode' => 'sync',
                'filename' => 'contatos.xlsx',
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
        $sheet = $workbook->getActiveSheet();

        $this->assertSame('empresa.nome', $sheet->getCell('A1')->getValue());
        $this->assertSame('empresa.contatos.nome', $sheet->getCell('B1')->getValue());
        $this->assertSame('Empresa XPTO', $sheet->getCell('A2')->getValue());
        $this->assertSame('Maria', $sheet->getCell('B2')->getValue());
        $this->assertSame('Joao', $sheet->getCell('B3')->getValue());
    }

    public function test_export_sync_with_multi_sheet_creates_root_and_derived_tabs(): void
    {
        $response = $this->postJson('/api/reports/dynamic-json/excel/export', [
            'document' => [
                'mode' => 'sync',
                'filename' => 'empresa.xlsx',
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

        $this->assertNotNull($workbook->getSheetByName('Root'));
        $this->assertNotNull($workbook->getSheetByName('empresa contatos'));
        $this->assertNotNull($workbook->getSheetByName('empresa contratos'));
    }

    public function test_export_sync_escapes_formula_injection_values(): void
    {
        $response = $this->postJson('/api/reports/dynamic-json/excel/export', [
            'document' => [
                'mode' => 'sync',
                'filename' => 'seguro.xlsx',
            ],
            'export' => [
                'strategy' => 'flatten',
            ],
            'payload' => [
                'cliente' => [
                    'observacao' => '=CMD()',
                ],
            ],
        ]);

        $response->assertOk();

        $workbook = $this->loadWorkbookFromBinary($response->getContent());
        $sheet = $workbook->getActiveSheet();

        $this->assertSame("'=CMD()", $sheet->getCell('A2')->getValue());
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

    public function test_export_async_flow_completes_and_exposes_status_and_download(): void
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

        $jobUuid = (string) $response->json('job_uuid');

        $response->assertAccepted()
            ->assertJsonPath('success', true)
            ->assertJsonPath('mode', 'async')
            ->assertJsonPath('status', 'queued')
            ->assertJsonPath('download_url', null);

        $statusResponse = $this->getJson("/api/reports/dynamic-json/excel/jobs/{$jobUuid}");

        $statusResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('job_uuid', $jobUuid)
            ->assertJsonPath('status', 'completed')
            ->assertJsonPath('download_available', true)
            ->assertJsonPath(
                'download_url',
                route('reports.dynamic-json.excel.download', ['job_uuid' => $jobUuid]),
            );

        $file = $statusResponse->json('file');

        $this->assertIsArray($file);
        $this->assertSame('relatorio-assincrono.xlsx', $file['filename']);
        Storage::disk((string) config('filesystems.default'))->assertExists($file['path']);

        $downloadResponse = $this->get("/api/reports/dynamic-json/excel/jobs/{$jobUuid}/download");

        $downloadResponse->assertOk();
        $this->assertStringContainsString(
            'relatorio-assincrono.xlsx',
            (string) $downloadResponse->headers->get('content-disposition'),
        );
    }

    public function test_download_returns_gone_when_artifact_is_expired(): void
    {
        $store = $this->app->make(DynamicExcelJobStore::class);
        $jobUuid = 'd7f7dcde-8659-4300-b52b-3b5f1ec115a1';

        $store->createQueued($jobUuid, [
            'document' => ['mode' => 'async'],
        ]);

        $file = [
            'disk' => (string) config('filesystems.default'),
            'path' => 'reports/dynamic-json/excel/jobs/'.$jobUuid.'/expirado.xlsx',
            'filename' => 'expirado.xlsx',
            'size_bytes' => 10,
            'mime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'url' => null,
            'expires_at' => now()->subMinute()->toIso8601String(),
        ];

        Storage::disk((string) config('filesystems.default'))->put($file['path'], 'xlsx-binary');
        $store->markCompleted($jobUuid, $file);

        $response = $this->get("/api/reports/dynamic-json/excel/jobs/{$jobUuid}/download");

        $response->assertStatus(410)
            ->assertJsonPath('success', false);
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
}
