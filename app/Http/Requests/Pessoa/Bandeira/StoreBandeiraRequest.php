<?php

namespace App\Http\Requests\Pessoa\Bandeira;

use Illuminate\Foundation\Http\FormRequest;

class StoreBandeiraRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nome_bandeira' => [
                'required',
                'string',
                'max:100',
                'unique:tb_bandeira,nome_bandeira'
            ],
        ];
    }
        public function messages(): array
    {
        return [
            'nome_bandeira.required' => 'O nome da bandeira é obrigatório.',
            'nome_bandeira.max'      => 'O nome da bandeira deve ter no máximo 100 caracteres.',
            'nome_bandeira.unique'   => 'Já existe uma bandeira cadastrada com esse nome.',
        ];
    }

    /**
     * (Opcional) Sanitização dos dados
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'nome_bandeira' => trim($this->nome_bandeira),
        ]);
    }
}
