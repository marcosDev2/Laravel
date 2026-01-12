<?php

namespace App\Http\Requests\Controladoria\PlanoDeContas;

use Illuminate\Foundation\Http\FormRequest;

class StorePlanoDeContasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ajuste se tiver policy
    }

    public function rules(): array
    {
        return [
            'uuid_empresa' => ['required', 'array', 'min:1'],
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

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $data = $this->validated();

            // regra contábil: conta sintética não pode receber lançamento
            if (
                ($data['conta_sintetica'] ?? false) &&
                ($data['conta_fluxo'] ?? false)
            ) {
                $validator->errors()->add(
                    'conta_fluxo',
                    'Conta sintética não pode ser conta fluxo.'
                );
            }

            // saldo inicial exige data
            if (
                isset($data['saldo_inicial']) &&
                $data['saldo_inicial'] > 0 &&
                empty($data['data_saldo_inicial'])
            ) {
                $validator->errors()->add(
                    'data_saldo_inicial',
                    'Data do saldo inicial é obrigatória quando há saldo inicial.'
                );
            }
        });
    }
}