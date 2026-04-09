<?php

namespace Tests\Feature\Reports;

use App\Jobs\GenerateDynamicPdfJob;
use App\Services\Reports\PdfGenerator;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class DynamicPdfEndpointsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake((string) config('filesystems.default'));
        Cache::flush();
    }

    public function test_render_sync_with_simple_json_returns_pdf(): void
    {
        $generator = $this->fakePdfGenerator('%PDF-simulado-simple%');

        $this->app->instance(PdfGenerator::class, $generator);

        $response = $this->postJson('/api/reports/dynamic-json/render', [
            'document' => [
                'mode' => 'sync',
                'filename' => 'relatorio-dinamico.pdf',
                'title' => 'Relatorio Dinamico',
                'subtitle' => 'Resumo do cliente',
            ],
            'payload' => [
                'cliente' => [
                    'nome' => 'Empresa XPTO',
                    'ativo' => true,
                    'criado_em' => '2026-04-09',
                ],
                'itens' => ['A', 'B', 'C'],
            ],
        ]);

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $response->assertHeader('Content-Disposition', 'inline; filename="relatorio-dinamico.pdf"');
        $this->assertSame('%PDF-simulado-simple%', $response->getContent());

        $this->assertStringContainsString('Relatorio Dinamico', $generator->receivedHtml);
        $this->assertStringContainsString('Empresa XPTO', $generator->receivedHtml);
        $this->assertStringContainsString('Sim', $generator->receivedHtml);
        $this->assertStringContainsString('09/04/2026', $generator->receivedHtml);
    }

    public function test_render_sync_with_nested_json_renders_nested_sections_and_tables(): void
    {
        $generator = $this->fakePdfGenerator('%PDF-simulado-nested%');

        $this->app->instance(PdfGenerator::class, $generator);

        $response = $this->postJson('/api/reports/dynamic-json/render', [
            'document' => [
                'mode' => 'sync',
                'filename' => 'relatorio-aninhado.pdf',
                'title' => 'Relatorio Aninhado',
                'subtitle' => 'Estrutura completa',
            ],
            'payload' => [
                'empresa' => [
                    'nome' => 'Empresa XPTO',
                    'endereco' => [
                        'cidade' => 'Cuiaba',
                        'estado' => 'MT',
                    ],
                    'contatos' => [
                        ['nome' => 'Maria', 'cargo' => 'Financeiro'],
                        ['nome' => 'Joao', 'cargo' => 'Operacoes'],
                    ],
                    'tags' => ['vip', 'premium'],
                ],
            ],
        ]);

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame('%PDF-simulado-nested%', $response->getContent());

        $this->assertStringContainsString('Relatorio Aninhado', $generator->receivedHtml);
        $this->assertStringContainsString('Estrutura completa', $generator->receivedHtml);
        $this->assertStringContainsString('Empresa', $generator->receivedHtml);
        $this->assertStringContainsString('Cuiaba', $generator->receivedHtml);
        $this->assertStringContainsString('Maria', $generator->receivedHtml);
        $this->assertStringContainsString('Financeiro', $generator->receivedHtml);
        $this->assertStringContainsString('vip', $generator->receivedHtml);
    }

    public function test_render_returns_validation_error_for_invalid_json_payload(): void
    {
        $response = $this->postJson('/api/reports/dynamic-json/render', [
            'document' => [
                'mode' => 'sync',
                'filename' => 'relatorio-invalido.pdf',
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

    public function test_render_async_flow_completes_and_exposes_status_and_download(): void
    {
        $this->markTestSkipped('Fluxo assíncrono temporariamente desativado no contrato HTTP.');

        $generator = $this->fakePdfGenerator('%PDF-simulado-async%');
        $dispatcher = $this->fakeAsyncDispatcher();

        $this->app->instance(PdfGenerator::class, $generator);
        $this->app->instance(Dispatcher::class, $dispatcher);

        $response = $this->postJson('/api/reports/dynamic-json/render', [
            'document' => [
                'mode' => 'async',
                'filename' => 'relatorio-assincrono.pdf',
                'title' => 'Relatorio Assincrono',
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
            route('reports.dynamic-json.status', ['job_uuid' => $jobUuid]),
            $response->json('status_url'),
        );

        $statusResponse = $this->getJson("/api/reports/dynamic-json/jobs/{$jobUuid}");

        $statusResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('job_uuid', $jobUuid)
            ->assertJsonPath('status', 'completed')
            ->assertJsonPath('download_available', true)
            ->assertJsonPath(
                'download_url',
                route('reports.dynamic-json.download', ['job_uuid' => $jobUuid]),
            );

        $file = $statusResponse->json('file');

        $this->assertIsArray($file);
        $this->assertSame('relatorio-assincrono.pdf', $file['filename']);
        Storage::disk((string) config('filesystems.default'))->assertExists($file['path']);

        $downloadResponse = $this->get("/api/reports/dynamic-json/jobs/{$jobUuid}/download");

        $downloadResponse->assertOk();
        $this->assertStringContainsString(
            'relatorio-assincrono.pdf',
            (string) $downloadResponse->headers->get('content-disposition'),
        );
        $this->assertStringContainsString('Relatorio Assincrono', $generator->receivedHtml);
        $this->assertStringContainsString('Empresa Beta', $generator->receivedHtml);
    }

    private function fakePdfGenerator(string $binary): PdfGenerator
    {
        return new class ($binary) extends PdfGenerator
        {
            public string $receivedHtml = '';

            public function __construct(
                private readonly string $binary,
            ) {}

            public function generate(string $html): string
            {
                $this->receivedHtml = $html;

                return $this->binary;
            }
        };
    }

    private function fakeAsyncDispatcher(): Dispatcher
    {
        $dispatcher = Mockery::mock(Dispatcher::class);
        $dispatcher->shouldReceive('dispatch')
            ->once()
            ->with(Mockery::type(GenerateDynamicPdfJob::class))
            ->andReturnUsing(function (GenerateDynamicPdfJob $job) {
                app()->call([$job, 'handle']);

                return $job;
            });

        return $dispatcher;
    }
}
