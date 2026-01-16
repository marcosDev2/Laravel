<?php

namespace App\Http\Requests\Pessoa\Banco;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBancoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => [
                'sometimes',
                'string',
                'max:100',
            ],
            'codigo' => [
                'sometimes',
                'string',
                'max:10',
                Rule::unique('banco', 'codigo')->ignore($this->route('uuid'), 'uuid'),
            ],
            'ativo' => [
                'sometimes',
                'boolean',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.max' => 'O nome do banco não pode ter mais de 100 caracteres.',
            'codigo.max' => 'O código do banco não pode ter mais de 10 caracteres.',
            'codigo.unique' => 'Já existe um banco com este código.',
        ];
    }
}
