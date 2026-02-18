<?php

namespace App\Http\Requests\Controladoria\PlanoDeContas;

use App\Rules\Controladoria\ValidPlanoIndice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'indice' => [
                'required',
                'string',
                'max:20',
                new ValidPlanoIndice(),
                Rule::unique('plano_de_contas', 'indice'),
            ],
            'indice_cosif' => ['nullable', 'string', 'max:30'],
            'indice_contabilidade' => ['nullable', 'string', 'max:30'],
            'descricao' => ['required', 'string'],
            'conta_sintetica' => ['required', 'boolean'],
            'conta_fluxo' => ['required', 'boolean'],
            'conta_bancaria' => ['required', 'boolean'],

            // novo: array de saldos por empresa
            'saldos_iniciais' => ['nullable', 'array'],
            'saldos_iniciais.*.uuid_empresa' => ['required', 'uuid'],
            'saldos_iniciais.*.saldo_inicial' => ['required', 'numeric'],
            'saldos_iniciais.*.data_saldo_inicial' => ['required', 'date'],

            'dados_bancarios' => ['nullable', 'array'],
            'dados_bancarios.*.uuid' => ['nullable', 'uuid'],
            'dados_bancarios.*.banco_uuid' => ['required_with:dados_bancarios', 'uuid', 'exists:banco,uuid'],
            'dados_bancarios.*.agencia' => ['nullable', 'string', 'max:20'],
            'dados_bancarios.*.agencia_digito' => ['nullable', 'string', 'max:5'],
            'dados_bancarios.*.conta' => ['nullable', 'string', 'max:30'],
            'dados_bancarios.*.conta_digito' => ['nullable', 'string', 'max:5'],
            'dados_bancarios.*.data_saldo_inicial' => ['nullable', 'date'],
            'dados_bancarios.*.saldo_inicial' => ['nullable', 'numeric'],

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

            if (($data['conta_bancaria'] ?? false) && empty($data['dados_bancarios'])) {
                $validator->errors()->add(
                    'dados_bancarios',
                    'Dados bancários são obrigatórios para contas do tipo Banco.'
                );
            }

            // saldo inicial exige data -> valida cada item em saldos_iniciais
            if (!empty($data['saldos_iniciais']) && is_array($data['saldos_iniciais'])) {
                foreach ($data['saldos_iniciais'] as $i => $item) {
                    $saldo = $item['saldo_inicial'] ?? null;
                    $dataRef = $item['data_saldo_inicial'] ?? null;
                    if (isset($saldo) && $saldo > 0 && empty($dataRef)) {
                        $validator->errors()->add(
                            "saldos_iniciais.{$i}.data_saldo_inicial",
                            'Data do saldo inicial é obrigatória quando há saldo inicial.'
                        );
                    }
                }
            }
        });
    }
}