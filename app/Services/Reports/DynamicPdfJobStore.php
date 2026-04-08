<?php

namespace App\Services\Reports;

use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DynamicPdfJobStore
{
    private const CACHE_TTL_HOURS = 24;

    private const STORAGE_DIRECTORY = 'reports/dynamic-json/jobs';

    public function __construct(
        private readonly CacheFactory $cacheFactory,
        private readonly FilesystemFactory $filesystemFactory,
    ) {}

    public function createQueued(string $jobUuid, array $input): array
    {
        return $this->write($jobUuid, [
            'status' => 'queued',
            'mode' => data_get($input, 'document.mode', 'async'),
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
            'error_message' => null,
            'attempts' => ((int) ($existing['attempts'] ?? 0)) + 1,
        ]);
    }

    public function markCompleted(string $jobUuid, array $file): array
    {
        return $this->write($jobUuid, [
            'status' => 'completed',
            'error_message' => null,
            'file' => $file,
        ]);
    }

    public function markFailed(string $jobUuid, string $message): array
    {
        return $this->write($jobUuid, [
            'status' => 'failed',
            'error_message' => $message,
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

        return $this->disk($file['disk'])->exists($file['path']);
    }

    /**
     * @return array{disk: string, path: string, filename: string, size_bytes: int, mime: string}
     */
    public function storePdf(string $jobUuid, string $binary, string $filename): array
    {
        $disk = (string) config('filesystems.default');
        $safeFilename = $this->sanitizeFilename($filename);
        $path = sprintf('%s/%s/%s', self::STORAGE_DIRECTORY, $jobUuid, $safeFilename);

        $stored = $this->disk($disk)->put($path, $binary);

        if ($stored === false) {
            throw new RuntimeException('Não foi possível armazenar o PDF gerado para o job informado.');
        }

        return [
            'disk' => $disk,
            'path' => $path,
            'filename' => $safeFilename,
            'size_bytes' => strlen($binary),
            'mime' => 'application/pdf',
        ];
    }

    public function download(string $jobUuid): StreamedResponse
    {
        $status = $this->get($jobUuid);
        $file = $status['file'] ?? null;

        if (! is_array($file) || ! isset($file['disk'], $file['path'], $file['filename'])) {
            throw new RuntimeException('Arquivo PDF não encontrado para o job informado.');
        }

        return $this->disk($file['disk'])->download($file['path'], $file['filename']);
    }

    private function write(string $jobUuid, array $attributes): array
    {
        $existing = $this->get($jobUuid) ?? [];
        $timestamp = now()->toIso8601String();

        $payload = array_merge($existing, $attributes, [
            'job_uuid' => $jobUuid,
            'updated_at' => $timestamp,
            'expires_at' => now()->addHours(self::CACHE_TTL_HOURS)->toIso8601String(),
        ]);

        if (! isset($payload['created_at'])) {
            $payload['created_at'] = $timestamp;
        }

        $this->cache()->put(
            $this->cacheKey($jobUuid),
            $payload,
            now()->addHours(self::CACHE_TTL_HOURS),
        );

        return $payload;
    }

    private function cacheKey(string $jobUuid): string
    {
        return sprintf('reports.dynamic-json.job.%s', $jobUuid);
    }

    private function cache(): \Illuminate\Contracts\Cache\Repository
    {
        return $this->cacheFactory->store();
    }

    private function disk(string $disk): FilesystemAdapter
    {
        $filesystem = $this->filesystemFactory->disk($disk);

        if (! $filesystem instanceof FilesystemAdapter) {
            throw new RuntimeException('O disco configurado não suporta operações avançadas de download.');
        }

        return $filesystem;
    }

    private function sanitizeFilename(string $filename): string
    {
        $extension = Str::endsWith(Str::lower($filename), '.pdf') ? '.pdf' : '';
        $name = $extension === '.pdf' ? substr($filename, 0, -4) : $filename;
        $sanitized = Str::of($name)
            ->ascii()
            ->replaceMatches('/[^A-Za-z0-9._-]+/', '-')
            ->trim('.-_')
            ->value();

        if ($sanitized === '') {
            $sanitized = 'documento';
        }

        return $sanitized.$extension;
    }
}
