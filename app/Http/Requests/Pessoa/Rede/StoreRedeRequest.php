<?php

namespace App\Http\Requests\Pessoa\Rede;

use Illuminate\Foundation\Http\FormRequest;

class StoreRedeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'nome' => [
                'required',
                'string',
                'max:100',
                'unique:rede,nome'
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
            'nome.required' => 'O nome da rede é obrigatório.',
            'nome.max'      => 'O nome da rede deve ter no máximo 100 caracteres.',
            'nome.unique'   => 'Já existe uma rede cadastrada com esse nome.',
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
