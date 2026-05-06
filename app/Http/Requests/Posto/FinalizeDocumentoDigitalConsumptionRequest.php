<?php

namespace App\Http\Requests\Posto;

use Illuminate\Foundation\Http\FormRequest;

class FinalizeDocumentoDigitalConsumptionRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $documentos = $this->input('documentos_uuid', []);

        if (! is_array($documentos)) {
            $documentos = [$documentos];
        }

        $this->merge([
            'documento_uuid' => (string) $this->input('documento_uuid', ''),
            'token' => preg_replace('/\D/', '', trim((string) $this->input('token', ''))),
            'documentos_uuid' => array_values(array_filter(array_map(
                static fn ($uuid) => is_string($uuid) ? trim($uuid) : $uuid,
                $documentos
            ))),
        ]);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'documento_uuid' => ['required', 'uuid'],
            'token' => ['required', 'digits:6'],
            'documentos_uuid' => ['required', 'array', 'min:1'],
            'documentos_uuid.*' => ['required', 'uuid'],
            'peso_chegada' => ['sometimes', 'nullable', 'numeric', 'gt:0'],
            'valor' => ['sometimes', 'nullable', 'numeric', 'gt:0'],
            'parcelas_consumo' => ['sometimes', 'array'],
            'parcelas_consumo.*.documento_uuid' => ['required_with:parcelas_consumo', 'uuid'],
            'parcelas_consumo.*.tipo_documento' => ['required_with:parcelas_consumo', 'string', 'max:80'],
            'parcelas_consumo.*.peso_chegada' => ['sometimes', 'nullable', 'numeric', 'gt:0'],
            'parcelas_consumo.*.valor' => ['sometimes', 'nullable', 'numeric', 'gt:0'],
            'arquivos' => ['sometimes', 'array'],
            'arquivos.*' => ['file', 'max:5120'],
        ];
    }
}
