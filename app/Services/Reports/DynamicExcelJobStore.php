<?php

namespace App\Services\Reports;

use App\Repositories\Reports\StoredExcelRepository;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DynamicExcelJobStore
{
    public function __construct(
        private readonly CacheFactory $cacheFactory,
        private readonly StoredExcelRepository $storedExcelRepository,
    ) {}

    public function createQueued(string $jobUuid, array $input): array
    {
        $strategy = data_get($input, 'export.strategy', 'auto');

        if (! is_string($strategy) || $strategy === '' || $strategy === 'auto') {
            $strategy = (string) data_get($input, '_estimate.recommended_strategy', 'flatten');
        }

        return $this->write($jobUuid, [
            'status' => 'queued',
            'mode' => data_get($input, 'document.mode', 'async'),
            'strategy' => $strategy,
            'estimate' => $this->extractEstimate($input),
            'document' => [
                'filename' => data_get($input, 'document.filename'),
                'title' => data_get($input, 'document.title'),
                'subtitle' => data_get($input, 'document.subtitle'),
            ],
            'error_message' => null,
            'file' => null,
        ]);
    }

    public function markProcessing(string $jobUuid): array
    {
        $existing = $this->get($jobUuid) ?? [];

        return $this->write($jobUuid, [
            'status' => 'processing',
            'mode' => $existing['mode'] ?? 'async',
            'strategy' => $existing['strategy'] ?? 'auto',
            'estimate' => $existing['estimate'] ?? null,
            'error_message' => null,
            'attempts' => ((int) ($existing['attempts'] ?? 0)) + 1,
            'processing_started_at' => now()->toIso8601String(),
        ]);
    }

    public function markCompleted(string $jobUuid, array $file): array
    {
        $existing = $this->get($jobUuid) ?? [];

        return $this->write($jobUuid, [
            'status' => 'completed',
            'error_message' => null,
            'file' => $file,
            'completed_at' => now()->toIso8601String(),
            'duration_ms' => $this->durationFromExisting($existing),
        ]);
    }

    public function markFailed(string $jobUuid, string $message): array
    {
        $existing = $this->get($jobUuid) ?? [];

        return $this->write($jobUuid, [
            'status' => 'failed',
            'error_message' => $message,
            'failed_at' => now()->toIso8601String(),
            'duration_ms' => $this->durationFromExisting($existing),
        ]);
    }

    public function get(string $jobUuid): ?array
    {
        $status = $this->cache()->get($this->cacheKey($jobUuid));

        return is_array($status) ? $status : null;
    }

    public function hasStoredFile(string $jobUuid): bool
    {
        $status = $this->get($jobUuid);
        $file = $status['file'] ?? null;

        if (! is_array($file) || ! isset($file['disk'], $file['path'])) {
            return false;
        }

        return $this->storedExcelRepository->exists($file);
    }

    /**
     * @return array{
     *     disk: string,
     *     path: string,
     *     filename: string,
     *     size_bytes: int,
     *     mime: string,
     *     url: ?string,
     *     expires_at: string
     * }
     */
    public function storeExcel(string $jobUuid, string $binary, string $filename): array
    {
        return $this->storedExcelRepository->store(
            $jobUuid,
            $binary,
            $filename,
            now()->addHours($this->ttlHours()),
        );
    }

    public function download(string $jobUuid): StreamedResponse
    {
        $status = $this->get($jobUuid);
        $file = $status['file'] ?? null;

        if (! is_array($file) || ! isset($file['disk'], $file['path'], $file['filename'])) {
            throw new RuntimeException('Arquivo Excel não encontrado para o job informado.');
        }

        return $this->storedExcelRepository->download($file);
    }

    private function write(string $jobUuid, array $attributes): array
    {
        $existing = $this->get($jobUuid) ?? [];
        $timestamp = now()->toIso8601String();

        $payload = array_merge($existing, $attributes, [
            'job_uuid' => $jobUuid,
            'updated_at' => $timestamp,
            'expires_at' => now()->addHours($this->ttlHours())->toIso8601String(),
        ]);

        if (! isset($payload['created_at'])) {
            $payload['created_at'] = $timestamp;
        }

        $this->cache()->put(
            $this->cacheKey($jobUuid),
            $payload,
            now()->addHours($this->ttlHours()),
        );

        return $payload;
    }

    private function cacheKey(string $jobUuid): string
    {
        return sprintf('reports.dynamic-json.excel.job.%s', $jobUuid);
    }

    private function cache(): \Illuminate\Contracts\Cache\Repository
    {
        return $this->cacheFactory->store();
    }

    private function ttlHours(): int
    {
        return (int) config('reports.dynamic_excel.jobs.ttl_hours', 24);
    }

    private function extractEstimate(array $input): ?array
    {
        $estimate = data_get($input, '_estimate');

        if (! is_array($estimate)) {
            return null;
        }

        return [
            'estimated_rows' => $estimate['estimated_rows'] ?? null,
            'estimated_columns' => $estimate['estimated_columns'] ?? null,
            'estimated_cells' => $estimate['estimated_cells'] ?? null,
            'estimated_sheets' => $estimate['estimated_sheets'] ?? null,
            'payload_size_bytes' => $estimate['payload_size_bytes'] ?? null,
        ];
    }

    private function durationFromExisting(array $existing): ?int
    {
        $startedAt = $existing['processing_started_at'] ?? $existing['created_at'] ?? null;

        if (! is_string($startedAt) || trim($startedAt) === '') {
            return null;
        }

        try {
            return now()->diffInMilliseconds($startedAt);
        } catch (\Throwable) {
            return null;
        }
    }
}
