<?php

namespace App\Repositories\Reports;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StoredExcelRepository
{
    private const DEFAULT_EXPIRATION_HOURS = 24;

    public function __construct(
        private readonly FilesystemFactory $filesystemFactory,
    ) {}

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
    public function store(
        string $jobUuid,
        string $binary,
        string $filename,
        ?CarbonInterface $expiresAt = null,
    ): array {
        $disk = (string) config('filesystems.default');
        $safeFilename = $this->sanitizeFilename($filename);
        $path = sprintf('%s/%s/%s', $this->storageDirectory(), $jobUuid, $safeFilename);
        $expiration = $expiresAt?->copy() ?? now()->addHours($this->defaultExpirationHours());

        $stored = $this->disk($disk)->put($path, $binary);

        if ($stored === false) {
            throw new RuntimeException('Não foi possível armazenar o arquivo Excel gerado.');
        }

        return [
            'disk' => $disk,
            'path' => $path,
            'filename' => $safeFilename,
            'size_bytes' => strlen($binary),
            'mime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'url' => $this->urlFor($disk, $path),
            'expires_at' => $expiration->toIso8601String(),
        ];
    }

    public function exists(array $file): bool
    {
        if (! $this->hasRequiredFileKeys($file)) {
            return false;
        }

        if ($this->isExpired($file)) {
            return false;
        }

        return $this->disk((string) $file['disk'])->exists((string) $file['path']);
    }

    public function download(array $file): StreamedResponse
    {
        if (! $this->hasRequiredFileKeys($file)) {
            throw new RuntimeException('Metadados do arquivo Excel armazenado estão incompletos.');
        }

        if ($this->isExpired($file)) {
            throw new RuntimeException('O arquivo Excel armazenado expirou e não está mais disponível para download.');
        }

        return $this->disk((string) $file['disk'])->download(
            (string) $file['path'],
            (string) $file['filename'],
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    public function isExpired(array $file): bool
    {
        $expiresAt = $file['expires_at'] ?? null;

        if (! is_string($expiresAt) || trim($expiresAt) === '') {
            return false;
        }

        try {
            return Carbon::parse($expiresAt)->isPast();
        } catch (\Throwable) {
            return false;
        }
    }

    public function delete(array $file): void
    {
        if (! $this->hasRequiredFileKeys($file)) {
            return;
        }

        $this->disk((string) $file['disk'])->delete((string) $file['path']);
    }

    private function hasRequiredFileKeys(array $file): bool
    {
        return isset($file['disk'], $file['path'], $file['filename']);
    }

    private function urlFor(string $disk, string $path): ?string
    {
        try {
            return $this->disk($disk)->url($path);
        } catch (\Throwable) {
            return null;
        }
    }

    private function disk(string $disk): FilesystemAdapter
    {
        $filesystem = $this->filesystemFactory->disk($disk);

        if (! $filesystem instanceof FilesystemAdapter) {
            throw new RuntimeException('O disco configurado não suporta operações de armazenamento de Excel.');
        }

        return $filesystem;
    }

    private function sanitizeFilename(string $filename): string
    {
        $extension = Str::endsWith(Str::lower($filename), '.xlsx') ? '.xlsx' : '';
        $name = $extension === '.xlsx' ? substr($filename, 0, -5) : $filename;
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

    private function defaultExpirationHours(): int
    {
        return (int) config('reports.dynamic_excel.jobs.ttl_hours', self::DEFAULT_EXPIRATION_HOURS);
    }

    private function storageDirectory(): string
    {
        return (string) config('reports.dynamic_excel.jobs.storage_directory', 'reports/dynamic-json/excel/jobs');
    }
}
