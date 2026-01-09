<?php

namespace App\Http\Requests\Pessoa\Classificacao;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClassificacaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $uuid = $this->route('classificacao');

        return [
            'classificacao' => [
                'required',
                'uuid',
            ],

            'nome' => [
                'required',
                'string',
                'max:100',
                Rule::unique('classificacao', 'nome')->ignore($uuid, 'uuid'),
            ],

            'ativo' => [
                'required',
                'boolean',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'classificacao.required' => 'O identificador da classificação é obrigatório.',
            'classificacao.uuid'     => 'O identificador da classificação deve ser um UUID válido.',

            'nome.required' => 'O nome da classificação é obrigatório.',
            'nome.max'      => 'O nome da classificação deve ter no máximo 100 caracteres.',
            'nome.unique'   => 'Já existe uma classificação cadastrada com esse nome.',

            'ativo.required' => 'O campo ativo é obrigatório.',
            'ativo.boolean'  => 'O campo ativo deve ser verdadeiro ou falso.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nome' => trim($this->nome),
        ]);
    }

    public function validationData(): array
    {
        return array_merge($this->all(), [
            'classificacao' => $this->route('classificacao'),
        ]);
    }
}
