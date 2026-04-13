<?php

namespace App\Http\Requests\Report;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class DynamicExcelRequest extends FormRequest
{
    private const MAX_PAYLOAD_BYTES = 26214400; // 25 MB

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $document = $this->input('document', []);
        $export = $this->input('export', []);

        if (is_array($document)) {
            $filename = $document['filename'] ?? null;

            if (is_string($filename) && $filename !== '') {
                $document['filename'] = $this->sanitizeFilename($filename);
            }

            // O módulo está operando temporariamente apenas em modo síncrono.
            // Mantemos a normalização aqui para que consumidores sem `document.mode`
            // continuem funcionando sem precisar mudar o payload agora.
            if (! isset($document['mode']) || $document['mode'] === null || $document['mode'] === '') {
                $document['mode'] = 'sync';
            }
        }

        if (is_array($export)) {
            if (! isset($export['strategy']) || $export['strategy'] === null || $export['strategy'] === '') {
                $export['strategy'] = 'auto';
            }

            if (! isset($export['max_depth']) || $export['max_depth'] === null || $export['max_depth'] === '') {
                $export['max_depth'] = 10;
            }

            if (! isset($export['max_rows_per_sheet']) || $export['max_rows_per_sheet'] === null || $export['max_rows_per_sheet'] === '') {
                $export['max_rows_per_sheet'] = 200000;
            }

            if (! isset($export['max_columns']) || $export['max_columns'] === null || $export['max_columns'] === '') {
                $export['max_columns'] = 500;
            }

            if (! isset($export['max_sheets']) || $export['max_sheets'] === null || $export['max_sheets'] === '') {
                $export['max_sheets'] = 10;
            }

            if (! isset($export['delimiter']) || ! is_string($export['delimiter']) || $export['delimiter'] === '') {
                $export['delimiter'] = '; ';
            }

            if (isset($export['explode_paths']) && is_array($export['explode_paths'])) {
                $export['explode_paths'] = array_values(array_filter(array_map(function (mixed $path): mixed {
                    if (! is_string($path)) {
                        return $path;
                    }

                    $normalized = trim($path);

                    if ($normalized === '') {
                        return null;
                    }

                    return preg_replace('/\[\]/', '', $normalized);
                }, $export['explode_paths']), static fn (mixed $path): bool => $path !== null));
            }
        }

        $this->merge([
            'document' => $document,
            'export' => $export,
        ]);
    }

    public function rules(): array
    {
        return [
            'document' => ['nullable', 'array'],
            'document.mode' => ['nullable', 'string', 'in:sync'],
            'document.filename' => ['nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9._-]+$/'],
            'document.title' => ['nullable', 'string', 'max:150'],
            'document.subtitle' => ['nullable', 'string', 'max:255'],
            'export' => ['nullable', 'array'],
            'export.strategy' => ['nullable', 'string', 'in:auto,flatten,explode,multi_sheet'],
            'export.explode_paths' => ['nullable', 'array', 'max:1'],
            'export.explode_paths.*' => ['string', 'max:255'],
            'export.max_depth' => ['nullable', 'integer', 'min:1', 'max:50'],
            'export.max_rows_per_sheet' => ['nullable', 'integer', 'min:1', 'max:200000'],
            'export.max_columns' => ['nullable', 'integer', 'min:1', 'max:500'],
            'export.max_sheets' => ['nullable', 'integer', 'min:1', 'max:10'],
            'export.delimiter' => ['nullable', 'string', 'max:10'],
            'payload' => [
                'required',
                $this->validJsonPayloadRule(),
                $this->payloadSizeRule(),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'document.array' => 'O campo document deve ser um objeto JSON válido.',
            'document.mode.in' => 'O modo do documento deve ser sync.',
            'document.filename.max' => 'O nome do arquivo não pode ter mais que 255 caracteres.',
            'document.filename.regex' => 'O nome do arquivo contém caracteres inválidos após sanitização.',
            'document.title.max' => 'O título do documento não pode ter mais que 150 caracteres.',
            'document.subtitle.max' => 'O subtítulo do documento não pode ter mais que 255 caracteres.',
            'export.array' => 'O campo export deve ser um objeto JSON válido.',
            'export.strategy.in' => 'A estratégia de exportação deve ser auto, flatten, explode ou multi_sheet.',
            'export.explode_paths.array' => 'O campo explode_paths deve ser uma lista de caminhos.',
            'export.explode_paths.max' => 'A versão inicial suporta apenas um explode path por exportação.',
            'export.max_depth.min' => 'A profundidade máxima deve ser maior que zero.',
            'export.max_depth.max' => 'A profundidade máxima não pode ser maior que 50.',
            'export.max_rows_per_sheet.max' => 'A quantidade máxima de linhas por aba não pode ser maior que 200000.',
            'export.max_columns.max' => 'A quantidade máxima de colunas não pode ser maior que 500.',
            'export.max_sheets.max' => 'A quantidade máxima de abas não pode ser maior que 10.',
            'payload.required' => 'O campo payload é obrigatório.',
        ];
    }

    private function validJsonPayloadRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (is_array($value) || is_object($value)) {
                return;
            }

            if (! is_string($value) || ! $this->isValidJsonString($value)) {
                $fail('O campo payload deve ser um JSON válido.');
            }
        };
    }

    private function payloadSizeRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if ($this->payloadSizeInBytes($value) > self::MAX_PAYLOAD_BYTES) {
                $fail('O payload excede o tamanho máximo permitido de 25MB.');
            }
        };
    }

    private function isValidJsonString(string $value): bool
    {
        if (trim($value) === '') {
            return false;
        }

        json_decode($value, true);

        return json_last_error() === JSON_ERROR_NONE;
    }

    private function payloadSizeInBytes(mixed $value): int
    {
        if (is_string($value)) {
            return strlen($value);
        }

        $encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $encoded === false ? 0 : strlen($encoded);
    }

    private function sanitizeFilename(string $filename): string
    {
        $extension = Str::of($filename)->lower()->endsWith('.xlsx') ? '.xlsx' : '';
        $name = $extension === '.xlsx'
            ? substr($filename, 0, -5)
            : $filename;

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
