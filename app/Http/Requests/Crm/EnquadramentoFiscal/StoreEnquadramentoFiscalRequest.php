<?php

namespace App\Http\Requests\Crm\EnquadramentoFiscal;

use Illuminate\Foundation\Http\FormRequest;

class StoreEnquadramentoFiscalRequest extends FormRequest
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
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nome' => [
                'required',
                'string',
                'max:100',
                'unique:enquadramento_fiscal,nome'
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
            'nome.required' => 'O nome do enquadramento fiscal é obrigatório.',
            'nome.max'      => 'O nome do enquadramento fiscal deve ter no máximo 100 caracteres.',
            'nome.unique'   => 'Já existe um enquadramento fiscal cadastrado com esse nome.',
            'ativo.required' => 'O campo ativo é obrigatório.',
            'ativo.boolean'  => 'O campo ativo deve ser verdadeiro ou falso.',
        ];
    }

    /**
     * (Opcional) Sanitização dos dados
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('nome')) {
            $this->merge([
                'nome' => trim($this->nome),
            ]);
        }
    }
}
