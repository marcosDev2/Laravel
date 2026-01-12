<?php

namespace App\Http\Requests\Pessoa\Tms;

use Illuminate\Foundation\Http\FormRequest;

class StoreTmsRequest extends FormRequest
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
                'unique:tms,nome'
            ],
            'ativo' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O nome é obrigatório.',
            'nome.max' => 'O nome deve ter no máximo 100 caracteres.',
            'nome.unique' => 'Já existe um registro com esse nome.',
            'ativo.required' => 'O campo ativo é obrigatório.',
            'ativo.boolean' => 'O campo ativo deve ser verdadeiro ou falso.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['nome' => trim($this->nome)]);
    }
}
