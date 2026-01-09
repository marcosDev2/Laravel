<?php

namespace App\Http\Requests\Pessoa\Bandeira;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBandeiraRequest extends FormRequest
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
        $uuid = $this->route('bandeira');

        return [
            // valida o parâmetro de rota {bandeira} como UUID
            'bandeira' => [
                'required',
                'uuid',
            ],

            'nome' => [
                'required',
                'string',
                'max:100',
                Rule::unique('bandeira', 'nome')->ignore($uuid, 'uuid'),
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
            'bandeira.required' => 'O identificador da bandeira é obrigatório.',
            'bandeira.uuid'     => 'O identificador da bandeira deve ser um UUID válido.',

            'nome.required' => 'O nome da bandeira é obrigatório.',
            'nome.max'      => 'O nome da bandeira deve ter no máximo 100 caracteres.',
            'nome.unique'   => 'Já existe uma bandeira cadastrada com esse nome.',

            'ativo.required' => 'O campo ativo é obrigatório.',
            'ativo.boolean'  => 'O campo ativo deve ser verdadeiro ou falso.',
        ];
    }

    /**
     * (Opcional) Sanitização dos dados
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'nome' => trim($this->nome),
        ]);
    }

    /**
     * Incluir o parâmetro de rota na payload de validação
     */
    public function validationData(): array
    {
        return array_merge($this->all(), [
            'bandeira' => $this->route('bandeira'),
        ]);
    }
}
