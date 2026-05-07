<?php

namespace App\Actions\Lancamento\Anexos;

class FormatLancamentoAnexoPayload
{
    /**
     * @param  array<string, mixed>  $storedFile
     */
    public function execute(array $storedFile): string
    {
        $payload = [
            'd' => (string) ($storedFile['disk'] ?? ''),
            'p' => (string) ($storedFile['path'] ?? ''),
        ];

        $originalName = (string) ($storedFile['original_name'] ?? '');

        if ($originalName !== '') {
            $payload['n'] = $originalName;
        }

        $encoded = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if (is_string($encoded) && $encoded !== '' && strlen($encoded) <= 255) {
            return $encoded;
        }

        return (string) ($storedFile['stored_name'] ?? '');
    }
}
