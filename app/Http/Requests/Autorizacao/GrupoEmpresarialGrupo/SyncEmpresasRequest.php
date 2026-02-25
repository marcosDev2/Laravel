<?php

namespace App\Http\Requests\Autorizacao\GrupoEmpresarialGrupo;

use Illuminate\Foundation\Http\FormRequest;

class SyncEmpresasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pessoa_uuids' => ['required', 'array'],
            'pessoa_uuids.*' => ['required', 'uuid'],
        ];
    }

    public function messages(): array
    {
        return [
            'pessoa_uuids.required' => 'É necessário informar as empresas.',
            'pessoa_uuids.array' => 'As empresas devem ser um array.',
            'pessoa_uuids.*.uuid' => 'Cada empresa deve ser um UUID válido.',
        ];
    }
}
