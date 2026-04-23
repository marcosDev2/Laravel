<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class EsqueciSenhaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'cpf' => preg_replace('/\D/', '', (string) $this->input('cpf', '')),
        ]);
    }

    public function rules(): array
    {
        return [
            'cpf' => ['required', 'string', 'cpf_cnpj'],
        ];
    }

    public function messages(): array
    {
        return [
            'cpf.required' => 'O CPF/CNPJ é obrigatório.',
            'cpf.cpf_cnpj' => 'O CPF/CNPJ informado deve ser válido.',
        ];
    }
}
