<?php

namespace App\Http\Requests\Crm\EnquadramentoFiscal;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEnquadramentoFiscalRequest extends FormRequest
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
        $uuid = $this->route('uuid');

        return [
            'enquadramento_fiscal' => [
                'required',
                'uuid',
            ],

            'nome' => [
                'required',
                'string',
                'max:100',
                Rule::unique('enquadramento_fiscal', 'nome')->ignore($uuid, 'uuid'),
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
            'enquadramento_fiscal.required' => 'O identificador do enquadramento fiscal é obrigatório.',
            'enquadramento_fiscal.uuid'     => 'O identificador deve ser um UUID válido.',
            'nome.required'                 => 'O nome do enquadramento fiscal é obrigatório.',
            'nome.max'                      => 'O nome do enquadramento fiscal deve ter no máximo 100 caracteres.',
            'nome.unique'                   => 'Já existe um enquadramento fiscal cadastrado com esse nome.',
            'ativo.required'                => 'O campo ativo é obrigatório.',
            'ativo.boolean'                 => 'O campo ativo deve ser verdadeiro ou falso.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'enquadramento_fiscal' => $this->route('uuid'),
        ]);

        if ($this->has('nome')) {
            $this->merge([
                'nome' => trim($this->nome),
            ]);
        }
    }
}
