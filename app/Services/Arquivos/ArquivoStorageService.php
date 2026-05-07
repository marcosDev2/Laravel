<?php

namespace App\Services\Arquivos;

use App\Services\Arquivos\Exceptions\InvalidFileException;
use App\Services\Arquivos\Exceptions\StorageWriteException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ArquivoStorageService
{
    /**
     * @param  array{context: string, ref_type: string, ref_id: string|int, disk?: string, allowed_mimes?: array<int, string>, max_size_mb?: int}  $ctx
     * @return array{original_name: string, stored_name: string, path: string, disk: string, mime: string, size: int, private: bool, checksum: ?string}
     */
    public function storeOne(UploadedFile $file, array $ctx, bool $private = true): array
    {
        $this->ensureUploadedFileIsValid($file);
        $this->validateFile($file, $ctx);

        $disk = (string) ($ctx['disk'] ?? config('filesystems.default'));
        $directory = $this->buildDirectory($ctx);
        $storedName = $this->buildStoredName($file);
        $diskDriver = Storage::disk($disk);
        $storedPath = $diskDriver->putFileAs($directory, $file, $storedName);

        if (!$storedPath) {
            throw new StorageWriteException('Não foi possível gravar o arquivo no disco configurado.');
        }

        return [
            'original_name' => $file->getClientOriginalName(),
            'stored_name' => $storedName,
            'path' => $storedPath,
            'disk' => $disk,
            'mime' => $file->getClientMimeType() ?? $file->getMimeType() ?? 'application/octet-stream',
            'size' => (int) $file->getSize(),
            'private' => $private,
            'checksum' => $this->generateChecksum($file),
        ];
    }

    /**
     * @param  array<int, UploadedFile|null>  $files
     * @param  array{context: string, ref_type: string, ref_id: string|int, disk?: string, allowed_mimes?: array<int, string>, max_size_mb?: int}  $ctx
     * @return array<int, array{original_name: string, stored_name: string, path: string, disk: string, mime: string, size: int, private: bool, checksum: ?string}>
     */
    public function storeMany(array $files, array $ctx, bool $private = true): array
    {
        $stored = [];

        try {
            foreach ($files as $file) {
                if ($file === null) {
                    continue;
                }

                if (!$file instanceof UploadedFile) {
                    throw new InvalidFileException('Todo item de arquivos[] deve ser uma instância de UploadedFile.');
                }

                $stored[] = $this->storeOne($file, $ctx, $private);
            }
        } catch (Throwable $exception) {
            $this->cleanupStoredFiles($stored);
            throw $exception;
        }

        return $stored;
    }

    public function deleteByPath(string $disk, string $path): void
    {
        /** @var \Illuminate\Filesystem\FilesystemAdapter $diskDriver */
        $diskDriver = Storage::disk($disk);

        $diskDriver->delete($path);
    }

    public function exists(string $disk, string $path): bool
    {
        /** @var \Illuminate\Filesystem\FilesystemAdapter $diskDriver */
        $diskDriver = Storage::disk($disk);

        return $diskDriver->exists($path);
    }

    public function move(string $disk, string $from, string $to): void
    {
        /** @var \Illuminate\Filesystem\FilesystemAdapter $diskDriver */
        $diskDriver = Storage::disk($disk);

        if (! $diskDriver->exists($from)) {
            throw new StorageWriteException('Arquivo não encontrado no disco informado.');
        }

        if (! $diskDriver->move($from, $to)) {
            throw new StorageWriteException('Não foi possível renomear o arquivo no disco informado.');
        }
    }

    public function download(string $disk, string $path, string $downloadName): StreamedResponse
    {
        /** @var \Illuminate\Filesystem\FilesystemAdapter $diskDriver */
        $diskDriver = Storage::disk($disk);

        if (! $diskDriver->exists($path)) {
            throw new StorageWriteException('Arquivo não encontrado no disco informado.');
        }

        return $diskDriver->download($path, $downloadName);
    }

    public function streamDownload(string $disk, string $path, string $downloadName): StreamedResponse
    {
        return $this->download($disk, $path, $downloadName);
    }

    public function response(string $disk, string $path, ?string $name = null, array $headers = []): StreamedResponse|BinaryFileResponse
    {
        /** @var \Illuminate\Filesystem\FilesystemAdapter $diskDriver */
        $diskDriver = Storage::disk($disk);

        if (! $diskDriver->exists($path)) {
            throw new StorageWriteException('Arquivo não encontrado no disco informado.');
        }

        return $diskDriver->response($path, $name, $headers);
    }

    public function streamInline(string $disk, string $path, string $displayName): StreamedResponse
    {
        if (!Storage::disk($disk)->exists($path)) {
            throw new StorageWriteException('Arquivo não encontrado no disco informado.');
        }

        return Storage::disk($disk)->response($path, $displayName);
    }

    private function ensureUploadedFileIsValid(UploadedFile $file): void
    {
        if (!$file->isValid()) {
            throw new InvalidFileException($file->getErrorMessage() ?: 'Upload inválido.');
        }
    }

    private function validateFile(UploadedFile $file, array $ctx): void
    {
        $maxSizeMb = (int) ($ctx['max_size_mb'] ?? config('arquivos.max_size_mb', 0));
        if ($maxSizeMb > 0) {
            $maxBytes = $maxSizeMb * 1024 * 1024;
            if (($file->getSize() ?? 0) > $maxBytes) {
                throw new InvalidFileException('Arquivo excede o tamanho máximo permitido.');
            }
        }

        $allowedMimes = $ctx['allowed_mimes'] ?? config('arquivos.allowed_mimes', []);
        if (!empty($allowedMimes)) {
            $mime = $file->getClientMimeType() ?? $file->getMimeType();
            if (!in_array($mime, $allowedMimes, true)) {
                throw new InvalidFileException('Tipo de arquivo não permitido.');
            }
        }
    }

    /**
     * @param  array{context: string, ref_type: string, ref_id: string|int}  $ctx
     */
    private function buildDirectory(array $ctx): string
    {
        foreach (['context', 'ref_type', 'ref_id'] as $key) {
            if (!array_key_exists($key, $ctx)) {
                throw new InvalidFileException("Parâmetro obrigatório ausente em ctx: {$key}.");
            }
        }

        $context = $this->sanitizeSegment((string) $ctx['context']);
        $refType = $this->sanitizeSegment((string) $ctx['ref_type']);
        $refId = $this->sanitizeSegment((string) $ctx['ref_id']);

        return trim("{$context}/{$refType}/{$refId}", '/');
    }

    private function buildStoredName(UploadedFile $file): string
    {
        $uuid = (string) Str::uuid();
        $extension = strtolower($file->getClientOriginalExtension() ?: ($file->guessExtension() ?: ''));

        return $extension !== '' ? "{$uuid}.{$extension}" : $uuid;
    }

    private function sanitizeSegment(string $value): string
    {
        $value = trim($value);
        $slug = Str::slug($value, '-');

        return $slug !== '' ? $slug : 'general';
    }

    private function generateChecksum(UploadedFile $file): ?string
    {
        $realPath = $file->getRealPath();
        if (!$realPath || !is_readable($realPath)) {
            return null;
        }

        return hash_file('sha256', $realPath) ?: null;
    }

    /**
     * @param  array<int, array{disk: string, path: string}>  $stored
     */
    private function cleanupStoredFiles(array $stored): void
    {
        foreach ($stored as $meta) {
            if (!isset($meta['disk'], $meta['path'])) {
                continue;
            }

            try {
                $this->deleteByPath($meta['disk'], $meta['path']);
            } catch (Throwable) {
                // ignore cleanup errors
            }
        }
    }
}
