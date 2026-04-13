<?php

namespace Tests\Unit\Service\Reports;

use App\Exports\Reports\JsonExcelExport;
use App\Jobs\GenerateExcelJob;
use App\Services\Reports\DynamicExcelJobStore;
use App\Services\Reports\JsonTabularProjectionBuilder;
use App\Services\Reports\JsonToExcelService;
use App\Services\Reports\ProjectionEstimator;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response as HttpResponse;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Exporter;
use PHPUnit\Framework\TestCase;

class JsonToExcelServiceTest extends TestCase
{
    public function test_handle_processes_sync_when_mode_is_sync(): void
    {
        $projectionBuilder = $this->createMock(JsonTabularProjectionBuilder::class);
        $projectionEstimator = $this->createMock(ProjectionEstimator::class);
        $jobStore = $this->createMock(DynamicExcelJobStore::class);
        $dispatcher = $this->createMock(Dispatcher::class);
        $urlGenerator = $this->createMock(UrlGenerator::class);
        $excelExporter = $this->createMock(Exporter::class);

        $input = [
            'document' => [
                'mode' => 'sync',
                'filename' => 'relatorio.xlsx',
            ],
            'export' => [
                'strategy' => 'flatten',
            ],
            'payload' => [
                'cliente' => [
                    'nome' => 'Empresa XPTO',
                ],
            ],
        ];

        $estimate = [
            'recommended_strategy' => 'flatten',
            'should_queue' => false,
            'estimated_rows' => 1,
            'estimated_sheets' => 1,
        ];

        $projection = [
            'strategy' => 'flatten',
            'sheets' => [
                [
                    'name' => 'Root',
                    'headings' => ['cliente.nome'],
                    'rows' => [['Empresa XPTO']],
                    'meta' => ['row_count' => 1],
                ],
            ],
        ];

        $projectionEstimator->expects($this->once())
            ->method('estimate')
            ->with($input['payload'], $input['export'])
            ->willReturn($estimate);
        $projectionBuilder->expects($this->once())
            ->method('build')
            ->with($input['payload'], [
                ...$input['export'],
                'strategy' => 'flatten',
            ])
            ->willReturn($projection);
        $excelExporter->expects($this->once())
            ->method('raw')
            ->with($this->isInstanceOf(JsonExcelExport::class), ExcelWriter::XLSX)
            ->willReturn('xlsx-binary');
        $jobStore->expects($this->never())->method('createQueued');
        $dispatcher->expects($this->never())->method('dispatch');
        $urlGenerator->expects($this->never())->method('route');

        $service = new JsonToExcelService(
            $projectionBuilder,
            $projectionEstimator,
            $jobStore,
            $dispatcher,
            $urlGenerator,
            $excelExporter,
        );

        $response = $service->handle($input);

        $this->assertInstanceOf(HttpResponse::class, $response);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('relatorio.xlsx', (string) $response->headers->get('Content-Disposition'));
        $this->assertSame('xlsx-binary', $response->getContent());
    }

    public function test_handle_dispatches_async_when_mode_is_async(): void
    {
        $projectionBuilder = $this->createMock(JsonTabularProjectionBuilder::class);
        $projectionEstimator = $this->createMock(ProjectionEstimator::class);
        $jobStore = $this->createMock(DynamicExcelJobStore::class);
        $dispatcher = $this->createMock(Dispatcher::class);
        $urlGenerator = $this->createMock(UrlGenerator::class);
        $excelExporter = $this->createMock(Exporter::class);

        $input = [
            'document' => [
                'mode' => 'async',
                'filename' => 'relatorio.xlsx',
            ],
            'export' => [
                'strategy' => 'explode',
            ],
            'payload' => [
                'clientes' => [
                    ['nome' => 'Empresa XPTO'],
                ],
            ],
        ];

        $estimate = [
            'recommended_strategy' => 'explode',
            'should_queue' => false,
            'estimated_rows' => 1,
            'estimated_sheets' => 1,
        ];

        $projectionEstimator->expects($this->once())
            ->method('estimate')
            ->with($input['payload'], $input['export'])
            ->willReturn($estimate);
        $projectionBuilder->expects($this->never())->method('build');
        $excelExporter->expects($this->never())->method('raw');
        $jobStore->expects($this->once())
            ->method('createQueued')
            ->with($this->isType('string'), $this->callback(function (array $payload): bool {
                return ($payload['document']['mode'] ?? null) === 'async'
                    && ($payload['export']['strategy'] ?? null) === 'explode'
                    && isset($payload['_estimate']['estimated_rows']);
            }));
        $dispatcher->expects($this->once())
            ->method('dispatch')
            ->with($this->callback(function (mixed $job): bool {
                return $job instanceof GenerateExcelJob
                    && is_string($job->jobUuid)
                    && $job->jobUuid !== '';
            }));
        $urlGenerator->expects($this->once())
            ->method('route')
            ->with('reports.dynamic-json.excel.status', $this->arrayHasKey('job_uuid'))
            ->willReturnCallback(fn (string $name, array $parameters): string => sprintf(
                'http://localhost/api/reports/dynamic-json/excel/jobs/%s',
                $parameters['job_uuid'],
            ));

        $service = new JsonToExcelService(
            $projectionBuilder,
            $projectionEstimator,
            $jobStore,
            $dispatcher,
            $urlGenerator,
            $excelExporter,
        );

        $response = $service->handle($input);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(202, $response->getStatusCode());
        $data = $response->getData(true);
        $this->assertSame('async', $data['mode']);
        $this->assertSame('queued', $data['status']);
    }

    public function test_handle_promotes_auto_to_async_when_estimate_requires_queue(): void
    {
        $projectionBuilder = $this->createMock(JsonTabularProjectionBuilder::class);
        $projectionEstimator = $this->createMock(ProjectionEstimator::class);
        $jobStore = $this->createMock(DynamicExcelJobStore::class);
        $dispatcher = $this->createMock(Dispatcher::class);
        $urlGenerator = $this->createMock(UrlGenerator::class);
        $excelExporter = $this->createMock(Exporter::class);

        $input = [
            'document' => [
                'mode' => 'auto',
                'filename' => 'relatorio.xlsx',
            ],
            'export' => [
                'strategy' => 'auto',
            ],
            'payload' => [
                'clientes' => array_fill(0, 10001, ['nome' => 'Empresa XPTO']),
            ],
        ];

        $estimate = [
            'recommended_strategy' => 'explode',
            'should_queue' => true,
            'estimated_rows' => 10001,
            'estimated_sheets' => 1,
        ];

        $projectionEstimator->expects($this->once())
            ->method('estimate')
            ->with($input['payload'], $input['export'])
            ->willReturn($estimate);
        $projectionBuilder->expects($this->never())->method('build');
        $excelExporter->expects($this->never())->method('raw');
        $jobStore->expects($this->once())
            ->method('createQueued')
            ->with($this->isType('string'), $this->callback(function (array $payload): bool {
                return ($payload['document']['mode'] ?? null) === 'async'
                    && ($payload['export']['strategy'] ?? null) === 'explode';
            }));
        $dispatcher->expects($this->once())->method('dispatch');
        $urlGenerator->expects($this->once())
            ->method('route')
            ->willReturnCallback(fn (string $name, array $parameters): string => sprintf(
                'http://localhost/api/reports/dynamic-json/excel/jobs/%s',
                $parameters['job_uuid'],
            ));

        $service = new JsonToExcelService(
            $projectionBuilder,
            $projectionEstimator,
            $jobStore,
            $dispatcher,
            $urlGenerator,
            $excelExporter,
        );

        $response = $service->handle($input);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(202, $response->getStatusCode());
        $this->assertSame('async', $response->getData(true)['mode']);
    }
}
