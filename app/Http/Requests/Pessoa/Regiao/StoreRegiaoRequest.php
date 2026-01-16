<?php

namespace App\Http\Requests\Pessoa\Regiao;

use Illuminate\Foundation\Http\FormRequest;

class StoreRegiaoRequest extends FormRequest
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
                'unique:regiao,nome',
            ],
            'ativo' => [
                'boolean',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O nome da região é obrigatório.',
            'nome.max' => 'O nome da região não pode ter mais de 100 caracteres.',
            'nome.unique' => 'Já existe uma região com este nome.',
        ];
    }
}
