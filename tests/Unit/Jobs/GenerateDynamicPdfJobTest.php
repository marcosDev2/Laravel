<?php

namespace Tests\Unit\Jobs;

use App\Jobs\GenerateDynamicPdfJob;
use App\Services\Reports\DynamicPdfJobStore;
use App\Services\Reports\DynamicPdfService;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class GenerateDynamicPdfJobTest extends TestCase
{
    public function test_handle_marks_job_completed_after_storing_pdf(): void
    {
        $service = $this->createMock(DynamicPdfService::class);
        $jobStore = $this->createMock(DynamicPdfJobStore::class);

        $input = [
            'document' => ['filename' => 'relatorio.pdf'],
            'payload' => ['cliente' => ['nome' => 'XPTO']],
        ];

        $job = new GenerateDynamicPdfJob('job-123', $input);

        $jobStore->expects($this->once())
            ->method('hasStoredFile')
            ->with('job-123')
            ->willReturn(false);
        $jobStore->expects($this->once())
            ->method('markProcessing')
            ->with('job-123');
        $service->expects($this->once())
            ->method('buildPdfArtifact')
            ->with($input)
            ->willReturn([
                'binary' => '%PDF-simulado%',
                'filename' => 'relatorio.pdf',
                'html' => '<html></html>',
            ]);
        $jobStore->expects($this->once())
            ->method('storePdf')
            ->with('job-123', '%PDF-simulado%', 'relatorio.pdf')
            ->willReturn([
                'disk' => 'local',
                'path' => 'reports/dynamic-json/jobs/job-123/relatorio.pdf',
                'filename' => 'relatorio.pdf',
                'size_bytes' => 13,
                'mime' => 'application/pdf',
            ]);
        $jobStore->expects($this->once())
            ->method('markCompleted')
            ->with('job-123', $this->isType('array'));
        $jobStore->expects($this->never())->method('markFailed');

        $job->handle($service, $jobStore);
    }

    public function test_handle_returns_early_when_job_was_already_completed(): void
    {
        $service = $this->createMock(DynamicPdfService::class);
        $jobStore = $this->createMock(DynamicPdfJobStore::class);

        $job = new GenerateDynamicPdfJob('job-123', [
            'document' => ['filename' => 'relatorio.pdf'],
            'payload' => ['cliente' => ['nome' => 'XPTO']],
        ]);

        $jobStore->expects($this->once())
            ->method('hasStoredFile')
            ->with('job-123')
            ->willReturn(true);
        $jobStore->expects($this->once())
            ->method('get')
            ->with('job-123')
            ->willReturn([
                'job_uuid' => 'job-123',
                'status' => 'completed',
            ]);
        $jobStore->expects($this->never())->method('markProcessing');
        $service->expects($this->never())->method('buildPdfArtifact');
        $jobStore->expects($this->never())->method('storePdf');
        $jobStore->expects($this->never())->method('markCompleted');

        $job->handle($service, $jobStore);
    }

    public function test_handle_marks_job_failed_before_rethrowing(): void
    {
        $service = $this->createMock(DynamicPdfService::class);
        $jobStore = $this->createMock(DynamicPdfJobStore::class);

        $job = new GenerateDynamicPdfJob('job-123', [
            'document' => ['filename' => 'relatorio.pdf'],
            'payload' => ['cliente' => ['nome' => 'XPTO']],
        ]);

        $jobStore->expects($this->once())
            ->method('hasStoredFile')
            ->with('job-123')
            ->willReturn(false);
        $jobStore->expects($this->once())
            ->method('markProcessing')
            ->with('job-123');
        $service->expects($this->once())
            ->method('buildPdfArtifact')
            ->willThrowException(new RuntimeException('Falha ao gerar PDF.'));
        $jobStore->expects($this->once())
            ->method('markFailed')
            ->with('job-123', 'Falha ao gerar PDF.');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Falha ao gerar PDF.');

        $job->handle($service, $jobStore);
    }
}
