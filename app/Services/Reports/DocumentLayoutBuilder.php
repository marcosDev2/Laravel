<?php

namespace App\Services\Reports;

class DocumentLayoutBuilder
{
    public function build(array $normalizedDocument, array $document = []): array
    {
        return [
            'title' => $document['title'] ?? 'Documento dinâmico',
            'subtitle' => $document['subtitle'] ?? null,
            'generated_at' => now()->format('d/m/Y H:i:s'),
            'document' => $normalizedDocument,
        ];
    }
}
