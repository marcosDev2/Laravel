<?php

namespace App\Jobs;

use App\Services\Reports\DynamicPdfJobStore;
use App\Services\Reports\DynamicPdfService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class GenerateDynamicPdfJob implements ShouldQueue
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
        DynamicPdfService $dynamicPdfService,
        DynamicPdfJobStore $jobStore,
    ): void
    {
        if ($jobStore->hasStoredFile($this->jobUuid) && ($jobStore->get($this->jobUuid)['status'] ?? null) === 'completed') {
            return;
        }

        $jobStore->markProcessing($this->jobUuid);

        try {
            $artifact = $dynamicPdfService->buildPdfArtifact($this->input);
            $file = $jobStore->storePdf($this->jobUuid, $artifact['binary'], $artifact['filename']);

            $jobStore->markCompleted($this->jobUuid, $file);
        } catch (Throwable $exception) {
            $jobStore->markFailed($this->jobUuid, $exception->getMessage());

            throw $exception;
        }
    }

    public function failed(Throwable $exception): void
    {
        app(DynamicPdfJobStore::class)->markFailed($this->jobUuid, $exception->getMessage());
    }
}
