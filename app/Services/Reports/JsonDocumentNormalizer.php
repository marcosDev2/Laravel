<?php

namespace App\Services\Reports;

class JsonDocumentNormalizer
{
    public function normalize(mixed $payload, array $document = []): array
    {
        return [
            'document' => $document,
            'payload' => $payload,
            'nodes' => [],
        ];
    }
}
