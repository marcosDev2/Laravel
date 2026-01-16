<?php

namespace App\Http\Requests\Pessoa\Banco;

use Illuminate\Foundation\Http\FormRequest;

class StoreBancoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => [
                'required',
                'string',
                'max:100',
            ],
            'codigo' => [
                'required',
                'string',
                'max:10',
                'unique:banco,codigo',
            ],
            'ativo' => [
                'boolean',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O nome do banco é obrigatório.',
            'nome.max' => 'O nome do banco não pode ter mais de 100 caracteres.',
            'codigo.required' => 'O código do banco é obrigatório.',
            'codigo.max' => 'O código do banco não pode ter mais de 10 caracteres.',
            'codigo.unique' => 'Já existe um banco com este código.',
        ];
    }
}
