<?php

namespace App\Http\Requests\Comercial\SocioDocumento;

use App\Support\Comercial\SocioDocumentoTipoCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpsertSocioDocumentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'socio_uuid' => ['required', 'uuid', Rule::exists('socio', 'pessoa_uuid')],
            'documentos' => ['required', 'array', 'min:1'],
            'documentos.*' => ['required', 'file'],
        ];
    }

    public function messages(): array
    {
        return [
            'socio_uuid.required' => 'O socio e obrigatorio.',
            'socio_uuid.uuid' => 'O socio deve ser informado com um UUID valido.',
            'socio_uuid.exists' => 'O socio informado nao foi encontrado.',
            'documentos.required' => 'Informe ao menos um documento para cadastro.',
            'documentos.array' => 'Os documentos devem ser informados em uma lista.',
            'documentos.min' => 'Informe ao menos um documento para cadastro.',
            'documentos.*.required' => 'O arquivo e obrigatorio para cada tipo informado.',
            'documentos.*.file' => 'Cada valor de documentos deve ser um arquivo valido.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'socio_uuid' => $this->route('socio_uuid'),
        ]);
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

        foreach (array_keys($documentos) as $tipo) {
            if (!is_string($tipo) || Str::isUuid($tipo)) {
                $validator->errors()->add(
                    'documentos.' . $tipo,
                    'Cada chave de documentos deve ser um tipo valido de documento do socio.'
                );
                continue;
            }

            if (!SocioDocumentoTipoCatalog::exists($tipo)) {
                $validator->errors()->add(
                    'documentos.' . $tipo,
                    'Cada chave de documentos deve ser um tipo valido de documento do socio.'
                );
            }
        }
    }
}
