<?php

namespace Tests\Unit\Service\Reports;

use App\Jobs\GenerateDynamicPdfJob;
use App\Services\Reports\BladeDocumentRenderer;
use App\Services\Reports\DocumentLayoutBuilder;
use App\Services\Reports\DynamicPdfJobStore;
use App\Services\Reports\DynamicPdfService;
use App\Services\Reports\JsonDocumentNormalizer;
use App\Services\Reports\PdfGenerator;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response as HttpResponse;
use PHPUnit\Framework\TestCase;

class DynamicPdfServiceTest extends TestCase
{
    public function test_handle_processes_sync_when_mode_is_sync(): void
    {
        $normalizer = $this->createMock(JsonDocumentNormalizer::class);
        $layoutBuilder = $this->createMock(DocumentLayoutBuilder::class);
        $renderer = $this->createMock(BladeDocumentRenderer::class);
        $pdfGenerator = $this->createMock(PdfGenerator::class);
        $jobStore = $this->createMock(DynamicPdfJobStore::class);
        $dispatcher = $this->createMock(Dispatcher::class);
        $urlGenerator = $this->createMock(UrlGenerator::class);

        $input = [
            'document' => [
                'mode' => 'sync',
                'filename' => 'relatorio.pdf',
            ],
            'payload' => [
                'cliente' => [
                    'nome' => 'Empresa XPTO',
                ],
            ],
        ];

        $normalizer->expects($this->once())
            ->method('normalize')
            ->with($input['payload'], $input['document'])
            ->willReturn(['normalized' => true]);

        $layoutBuilder->expects($this->once())
            ->method('build')
            ->with(['normalized' => true], $input['document'])
            ->willReturn(['title' => 'Relatório']);

        $renderer->expects($this->once())
            ->method('render')
            ->with(['title' => 'Relatório'])
            ->willReturn('<html><body>Relatório</body></html>');

        $pdfGenerator->expects($this->once())
            ->method('generate')
            ->with('<html><body>Relatório</body></html>')
            ->willReturn('%PDF-simulado%');

        $jobStore->expects($this->never())->method('createQueued');
        $dispatcher->expects($this->never())->method('dispatch');
        $urlGenerator->expects($this->never())->method('route');

        $service = new DynamicPdfService(
            $normalizer,
            $layoutBuilder,
            $renderer,
            $pdfGenerator,
            $jobStore,
            $dispatcher,
            $urlGenerator,
        );

        $response = $service->handle($input);

        $this->assertInstanceOf(HttpResponse::class, $response);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('relatorio.pdf', (string) $response->headers->get('Content-Disposition'));
        $this->assertSame('%PDF-simulado%', $response->getContent());
    }

    public function test_handle_dispatches_async_when_mode_is_async(): void
    {
        $normalizer = $this->createMock(JsonDocumentNormalizer::class);
        $layoutBuilder = $this->createMock(DocumentLayoutBuilder::class);
        $renderer = $this->createMock(BladeDocumentRenderer::class);
        $pdfGenerator = $this->createMock(PdfGenerator::class);
        $jobStore = $this->createMock(DynamicPdfJobStore::class);
        $dispatcher = $this->createMock(Dispatcher::class);
        $urlGenerator = $this->createMock(UrlGenerator::class);

        $input = [
            'document' => [
                'mode' => 'async',
                'filename' => 'relatorio.pdf',
            ],
            'payload' => [
                'cliente' => [
                    'nome' => 'Empresa XPTO',
                ],
            ],
        ];

        $normalizer->expects($this->never())->method('normalize');
        $layoutBuilder->expects($this->never())->method('build');
        $renderer->expects($this->never())->method('render');
        $pdfGenerator->expects($this->never())->method('generate');
        $jobStore->expects($this->once())
            ->method('createQueued')
            ->with($this->isType('string'), $this->callback(function (array $payload): bool {
                return ($payload['document']['mode'] ?? null) === 'async';
            }));

        $dispatcher->expects($this->once())
            ->method('dispatch')
            ->with($this->callback(function (mixed $job): bool {
                return $job instanceof GenerateDynamicPdfJob
                    && is_string($job->jobUuid)
                    && $job->jobUuid !== '';
            }));
        $urlGenerator->expects($this->exactly(1))
            ->method('route')
            ->with(
                'reports.dynamic-json.status',
                $this->arrayHasKey('job_uuid')
            )
            ->willReturnCallback(fn (string $name, array $parameters): string => sprintf(
                'http://localhost/api/reports/dynamic-json/jobs/%s',
                $parameters['job_uuid'],
            ));

        $service = new DynamicPdfService(
            $normalizer,
            $layoutBuilder,
            $renderer,
            $pdfGenerator,
            $jobStore,
            $dispatcher,
            $urlGenerator,
        );

        $response = $service->handle($input);

        $this->assertInstanceOf(JsonResponse::class, $response);
        /** @var JsonResponse $response */
        $this->assertSame(202, $response->getStatusCode());

        $data = $response->getData(true);

        $this->assertTrue($data['success']);
        $this->assertSame('async', $data['mode']);
        $this->assertSame('queued', $data['status']);
        $this->assertNotEmpty($data['job_uuid']);
        $this->assertArrayHasKey('status_url', $data);
        $this->assertArrayHasKey('download_url', $data);
    }
}
