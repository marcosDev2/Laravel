<?php

namespace App\Actions\Auth\MobileRegisterInit\Concerns;

use App\Models\Auth\MobileRegisterDocument;

trait FormatsMobileRegisterDocument
{
    protected function formatDocumentForProfile(MobileRegisterDocument $document, string $profileUuid): array
    {
        return [
            'uuid' => $document->uuid,
            'requirement_uuid' => $document->requirement_uuid,
            'eh_extra' => $document->requirement_uuid === null,
            'chave' => $document->chave,
            'nome' => $document->nome,
            'original_name' => $document->original_name,
            'disk' => $document->disk,
            'path' => $document->path,
            'mime' => $document->mime,
            'size' => $document->size,
            'uploaded_by_uuid' => $document->uploaded_by_uuid,
            'uploaded_by_role' => $document->uploaded_by_role,
            'visualizar_url' => url(sprintf(
                '/api/mobile-register-init/usuarios/%s/documentos/%s/visualizar',
                $profileUuid,
                $document->uuid
            )),
            'download_url' => url(sprintf(
                '/api/mobile-register-init/usuarios/%s/documentos/%s/download',
                $profileUuid,
                $document->uuid
            )),
            'created_at' => $document->created_at?->toISOString(),
        ];
    }

    protected function resolveDownloadName(MobileRegisterDocument $document): string
    {
        $name = (string) ($document->original_name ?: (basename((string) $document->path) ?: 'documento'));
        $name = str_replace(['/', '\\'], '-', $name);

        return $name === '' ? 'documento' : $name;
    }
}
