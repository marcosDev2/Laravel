<?php

namespace App\Services\MobileRegisterInit;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class MobileRegisterDocumentStorageService
{
    public function store(string $tipoPessoa, string $documento, string $key, UploadedFile $file): array
    {
        if (! $file->isValid()) {
            throw new RuntimeException($file->getErrorMessage() ?: 'Upload inválido.');
        }

        $disk = (string) config('filesystems.default');
        $extension = strtolower($file->getClientOriginalExtension() ?: ($file->guessExtension() ?: 'bin'));
        $storedName = (string) Str::uuid().'.'.$extension;
        $path = trim(sprintf(
            'mobile-register-init/%s/%s/%s',
            strtolower($tipoPessoa),
            preg_replace('/\D/', '', $documento),
            trim($key)
        ), '/');

        $storedPath = Storage::disk($disk)->putFileAs($path, $file, $storedName);

        if (! $storedPath) {
            throw new RuntimeException('Não foi possível salvar o documento do cadastro mobile.');
        }

        return [
            'original_name' => $file->getClientOriginalName(),
            'stored_name' => $storedName,
            'disk' => $disk,
            'path' => $storedPath,
            'mime' => $file->getClientMimeType() ?? $file->getMimeType() ?? 'application/octet-stream',
            'size' => (int) ($file->getSize() ?? 0),
        ];
    }
}
