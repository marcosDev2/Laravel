<?php

namespace App\Http\Requests\Report;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class DynamicPdfRequest extends FormRequest
{
    private const MAX_PAYLOAD_BYTES = 104857600; // 100MB

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $document = $this->input('document', []);

        if (! is_array($document)) {
            return;
        }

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

        $this->merge([
            'document' => $document,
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
            'document.header' => ['nullable', 'array'],
            'document.hide_empty' => ['nullable', 'boolean'],
            'document.max_depth' => ['nullable', 'integer', 'min:1', 'max:50'],
            'document.max_nodes' => ['nullable', 'integer', 'min:1', 'max:50000'],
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
            'document.header.array' => 'O cabeçalho do documento deve ser um objeto JSON válido.',
            'document.max_depth.min' => 'A profundidade máxima deve ser maior que zero.',
            'document.max_depth.max' => 'A profundidade máxima não pode ser maior que 50.',
            'document.max_nodes.min' => 'A quantidade máxima de nós deve ser maior que zero.',
            'document.max_nodes.max' => 'A quantidade máxima de nós não pode ser maior que 50000.',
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
                $fail('O payload excede o tamanho máximo permitido de 100MB.');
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
        $extension = Str::of($filename)->lower()->endsWith('.pdf') ? '.pdf' : '';
        $name = $extension === '.pdf'
            ? substr($filename, 0, -4)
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
