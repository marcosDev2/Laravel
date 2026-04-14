<?php

namespace Tests\Unit\Jobs;

use App\Jobs\GenerateExcelJob;
use App\Services\Reports\DynamicExcelJobStore;
use App\Services\Reports\JsonToExcelService;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class GenerateExcelJobTest extends TestCase
{
    public function test_handle_marks_job_completed_after_storing_excel(): void
    {
        $service = $this->createMock(JsonToExcelService::class);
        $jobStore = $this->createMock(DynamicExcelJobStore::class);

        $input = [
            'document' => ['filename' => 'relatorio.xlsx'],
            'payload' => ['cliente' => ['nome' => 'XPTO']],
        ];

        $job = new GenerateExcelJob('job-123', $input);

        $jobStore->expects($this->once())
            ->method('get')
            ->with('job-123')
            ->willReturn([]);
        $jobStore->expects($this->once())
            ->method('hasStoredFile')
            ->with('job-123')
            ->willReturn(false);
        $jobStore->expects($this->once())
            ->method('markProcessing')
            ->with('job-123');
        $service->expects($this->once())
            ->method('buildExcelArtifact')
            ->with($input, $input['payload'], null)
            ->willReturn([
                'binary' => 'xlsx-binary',
                'filename' => 'relatorio.xlsx',
                'projection' => ['strategy' => 'flatten'],
            ]);
        $jobStore->expects($this->once())
            ->method('storeExcel')
            ->with('job-123', 'xlsx-binary', 'relatorio.xlsx')
            ->willReturn([
                'disk' => 'local',
                'path' => 'reports/dynamic-json/excel/jobs/job-123/relatorio.xlsx',
                'filename' => 'relatorio.xlsx',
                'size_bytes' => 11,
                'mime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ]);
        $jobStore->expects($this->once())
            ->method('markCompleted')
            ->with('job-123', $this->isType('array'));
        $jobStore->expects($this->never())->method('markFailed');

        $job->handle($service, $jobStore);
    }

    public function test_handle_marks_job_failed_before_rethrowing(): void
    {
        $service = $this->createMock(JsonToExcelService::class);
        $jobStore = $this->createMock(DynamicExcelJobStore::class);

        $job = new GenerateExcelJob('job-123', [
            'document' => ['filename' => 'relatorio.xlsx'],
            'payload' => ['cliente' => ['nome' => 'XPTO']],
        ]);

        $jobStore->expects($this->once())
            ->method('get')
            ->with('job-123')
            ->willReturn([]);
        $jobStore->expects($this->once())
            ->method('hasStoredFile')
            ->with('job-123')
            ->willReturn(false);
        $jobStore->expects($this->once())
            ->method('markProcessing')
            ->with('job-123');
        $service->expects($this->once())
            ->method('buildExcelArtifact')
            ->willThrowException(new RuntimeException('Falha ao gerar Excel.'));
        $jobStore->expects($this->once())
            ->method('markFailed')
            ->with('job-123', 'Falha ao gerar Excel.');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Falha ao gerar Excel.');

        $job->handle($service, $jobStore);
    }

    public function test_handle_returns_early_when_job_was_already_completed(): void
    {
        $service = $this->createMock(JsonToExcelService::class);
        $jobStore = $this->createMock(DynamicExcelJobStore::class);

        $job = new GenerateExcelJob('job-123', [
            'document' => ['filename' => 'relatorio.xlsx'],
            'payload' => ['cliente' => ['nome' => 'XPTO']],
        ]);

        $jobStore->expects($this->once())
            ->method('get')
            ->with('job-123')
            ->willReturn([
                'job_uuid' => 'job-123',
                'status' => 'completed',
                'strategy' => 'flatten',
                'estimate' => ['estimated_rows' => 1, 'estimated_sheets' => 1],
            ]);
        $jobStore->expects($this->once())
            ->method('hasStoredFile')
            ->with('job-123')
            ->willReturn(true);
        $jobStore->expects($this->never())->method('markProcessing');
        $service->expects($this->never())->method('buildExcelArtifact');
        $jobStore->expects($this->never())->method('storeExcel');
        $jobStore->expects($this->never())->method('markCompleted');

        $job->handle($service, $jobStore);
    }
}
