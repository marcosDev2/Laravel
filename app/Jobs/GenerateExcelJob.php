<?php

namespace App\Jobs;

use App\Services\Reports\DynamicExcelJobStore;
use App\Services\Reports\JsonToExcelService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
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
    ): void {
        if ($jobStore->hasStoredFile($this->jobUuid) && ($jobStore->get($this->jobUuid)['status'] ?? null) === 'completed') {
            return;
        }

        $jobStore->markProcessing($this->jobUuid);

        try {
            $artifact = $jsonToExcelService->buildExcelArtifact(
                $this->input,
                $this->input['payload'] ?? null,
                $this->input['_estimate'] ?? null,
            );
            $file = $jobStore->storeExcel($this->jobUuid, $artifact['binary'], $artifact['filename']);

            $jobStore->markCompleted($this->jobUuid, $file);
        } catch (Throwable $exception) {
            $jobStore->markFailed($this->jobUuid, $exception->getMessage());

            throw $exception;
        }
    }

    public function failed(Throwable $exception): void
    {
        app(DynamicExcelJobStore::class)->markFailed($this->jobUuid, $exception->getMessage());
    }
}
