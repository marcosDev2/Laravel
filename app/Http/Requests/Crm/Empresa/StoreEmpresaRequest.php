<?php

namespace App\Http\Requests\Crm\Empresa;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEmpresaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pessoa_uuid' => [
                'required',
                'uuid',
                'exists:pgsql.crm.pessoa,uuid',
            ],
            'ativo' => [
                'boolean',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'pessoa_uuid.required' => 'O UUID da pessoa é obrigatório.',
            'pessoa_uuid.uuid' => 'O UUID da pessoa deve ser um UUID válido.',
            'pessoa_uuid.exists' => 'Pessoa não encontrada.',
        ];
    }
}
