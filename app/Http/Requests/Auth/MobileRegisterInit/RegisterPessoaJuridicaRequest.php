<?php

namespace App\Http\Requests\Auth\MobileRegisterInit;

class RegisterPessoaJuridicaRequest extends RegisterPessoaRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'cpf' => ['required', 'string', 'cpf_cnpj'],
        ];
    }

    public function messages(): array
    {
        return [
            'cpf.required' => 'O CPF/CNPJ e obrigatorio.',
            'cpf.cpf_cnpj' => 'O CPF/CNPJ informado deve ser valido.',
        ];
    }
}
