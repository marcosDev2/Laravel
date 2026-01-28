<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class StoreFinanceiroFaturaAnexosAction
{
    public function __construct(
        private readonly AttachFinanceiroFaturaAnexoAction $attachFinanceiroFaturaAnexoAction
    ) {
    }

    public function execute(Request $request, string $uuid): array
    {
        $files = $this->normalizeFiles($request->file('arquivos'));

        if ($files === []) {
            throw ValidationException::withMessages([
                'arquivos' => 'Envie pelo menos um arquivo em arquivos ou arquivos[]',
            ]);
        }

        $anexos = $this->attachFinanceiroFaturaAnexoAction->execute($uuid, $files);

        return [
            'data' => $anexos,
        ];
    }

    /**
     * @param  UploadedFile|array<int, UploadedFile|null>|null  $files
     * @return array<int, UploadedFile>
     */
    private function normalizeFiles(UploadedFile|array|null $files): array
    {
        if ($files instanceof UploadedFile) {
            return [$files];
        }

        if (! is_array($files)) {
            return [];
        }

        return array_values(array_filter($files, static fn ($file) => $file instanceof UploadedFile));
    }
}
