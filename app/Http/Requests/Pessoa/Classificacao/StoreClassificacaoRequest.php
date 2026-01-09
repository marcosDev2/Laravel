<?php

namespace App\Http\Requests\Pessoa\Classificacao;

use Illuminate\Foundation\Http\FormRequest;

class StoreClassificacaoRequest extends FormRequest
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
                'unique:classificacao,nome'
            ],
            'ativo' => [
                'required',
                'boolean'
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O nome da classificação é obrigatório.',
            'nome.max'      => 'O nome da classificação deve ter no máximo 100 caracteres.',
            'nome.unique'   => 'Já existe uma classificação cadastrada com esse nome.',
            'ativo.required'         => 'O campo ativo é obrigatório.',
            'ativo.boolean'          => 'O campo ativo deve ser verdadeiro ou falso.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nome' => trim($this->nome),
        ]);
    }
}
