<?php

namespace App\Http\Requests\Pessoa\Empresa;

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
            'pessoa_id' => [
                'required',
                'integer',
                Rule::exists('pessoa', 'id'),
            ],
            'ativo' => [
                'boolean',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'pessoa_id.required' => 'O ID da pessoa é obrigatório.',
            'pessoa_id.integer' => 'O ID da pessoa deve ser um número inteiro.',
            'pessoa_id.exists' => 'Pessoa não encontrada.',
        ];
    }
}
