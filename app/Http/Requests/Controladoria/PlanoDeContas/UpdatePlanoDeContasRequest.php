<?php

namespace App\Http\Requests\Controladoria\PlanoDeContas;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePlanoDeContasRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'uuid_empresa' => ['array'],
            'uuid_empresa.*' => ['uuid'],

            'natureza_da_conta' => ['required', 'integer', 'between:1,4'],
            'indice' => ['required', 'string', 'max:20'],
            'descricao' => ['required', 'string'],
            'conta_sintetica' => ['required', 'boolean'],
            'conta_fluxo' => ['required', 'boolean'],
            'conta_bancaria' => ['required', 'boolean'],
            'saldo_inicial' => ['nullable', 'numeric'],
            'data_saldo_inicial' => ['nullable', 'date'],
            'ativo' => ['required', 'boolean'],
        ];
    }
}
