<?php

namespace App\Jobs;

use App\Services\Reports\DynamicExcelJobStore;
use App\Services\Reports\JsonToExcelService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Throwable;

class GenerateExcelJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly string $jobUuid,
        public readonly array $input,
    ) {}

    public function handle(
        JsonToExcelService $jsonToExcelService,
        DynamicExcelJobStore $jobStore,
        ?LoggerInterface $logger = null,
    ): void {
        $logger ??= new NullLogger();
        $existing = $jobStore->get($this->jobUuid) ?? [];

        if ($jobStore->hasStoredFile($this->jobUuid) && ($existing['status'] ?? null) === 'completed') {
            $logger->info('reports.dynamic_excel.job.skipped', [
                'job_uuid' => $this->jobUuid,
                'status' => 'completed',
                'strategy' => $existing['strategy'] ?? data_get($this->input, 'export.strategy'),
                'estimated_rows' => data_get($existing, 'estimate.estimated_rows'),
                'estimated_sheets' => data_get($existing, 'estimate.estimated_sheets'),
            ]);

            return;
        }

        $jobStore->markProcessing($this->jobUuid);
        $startedAt = microtime(true);

        try {
            $artifact = $jsonToExcelService->buildExcelArtifact(
                $this->input,
                $this->input['payload'] ?? null,
                $this->input['_estimate'] ?? null,
            );
            $file = $jobStore->storeExcel($this->jobUuid, $artifact['binary'], $artifact['filename']);

            $jobStore->markCompleted($this->jobUuid, $file);
            $logger->info('reports.dynamic_excel.job.completed', [
                'job_uuid' => $this->jobUuid,
                'status' => 'completed',
                'strategy' => data_get($this->input, 'export.strategy'),
                'estimated_rows' => data_get($this->input, '_estimate.estimated_rows'),
                'estimated_sheets' => data_get($this->input, '_estimate.estimated_sheets'),
                'generated_sheets' => count(data_get($artifact, 'projection.sheets', [])),
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ]);
        } catch (Throwable $exception) {
            $jobStore->markFailed($this->jobUuid, $exception->getMessage());
            $logger->error('reports.dynamic_excel.job.failed', [
                'job_uuid' => $this->jobUuid,
                'status' => 'failed',
                'strategy' => data_get($this->input, 'export.strategy'),
                'estimated_rows' => data_get($this->input, '_estimate.estimated_rows'),
                'estimated_sheets' => data_get($this->input, '_estimate.estimated_sheets'),
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                'error_message' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    public function failed(Throwable $exception): void
    {
        app(DynamicExcelJobStore::class)->markFailed($this->jobUuid, $exception->getMessage());
    }
}
