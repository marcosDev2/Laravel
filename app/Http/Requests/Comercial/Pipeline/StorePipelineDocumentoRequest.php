<?php

namespace App\Http\Requests\Comercial\Pipeline;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

class StorePipelineDocumentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'documentos' => ['required', 'array', 'min:1'],
            'documentos.*' => ['required', 'file'],
        ];
    }

    public function messages(): array
    {
        return [
            'documentos.required' => 'Informe ao menos um documento para cadastro.',
            'documentos.array' => 'Os documentos devem ser informados em uma lista.',
            'documentos.min' => 'Informe ao menos um documento para cadastro.',
            'documentos.*.required' => 'O arquivo e obrigatorio para cada tipo informado.',
            'documentos.*.file' => 'Cada valor de documentos deve ser um arquivo valido.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function (Validator $validator) {
            $this->validateDocumentoKeys($validator);
        });
    }

    private function validateDocumentoKeys(Validator $validator): void
    {
        $documentos = $this->allFiles()['documentos'] ?? [];

        if (!is_array($documentos) || $documentos === []) {
            return;
        }

        foreach (array_keys($documentos) as $tipoUuid) {
            if (!is_string($tipoUuid) || !Str::isUuid($tipoUuid)) {
                $validator->errors()->add(
                    'documentos.' . $tipoUuid,
                    'Cada chave de documentos deve ser um UUID valido de tipo de documento.'
                );
            }
        }
    }
}
