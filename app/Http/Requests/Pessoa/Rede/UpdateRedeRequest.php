<?php

namespace App\Http\Requests\Pessoa\Rede;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRedeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $uuid = $this->route('rede');

        return [
            'rede' => [
                'required',
                'uuid',
            ],

            'nome' => [
                'required',
                'string',
                'max:100',
                Rule::unique('rede', 'nome')->ignore($uuid, 'uuid'),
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
            'rede.required' => 'O identificador da rede é obrigatório.',
            'rede.uuid'     => 'O identificador da rede deve ser um UUID válido.',

            'nome.required' => 'O nome da rede é obrigatório.',
            'nome.max'      => 'O nome da rede deve ter no máximo 100 caracteres.',
            'nome.unique'   => 'Já existe uma rede cadastrada com esse nome.',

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
            'rede' => $this->route('rede'),
        ]);
    }
}
