<?php

namespace App\Http\Requests\Controladoria\PlanoDeContas;

use App\Rules\Crm\ExistsEmpresaPessoaUuid;
use App\Rules\Controladoria\ValidPlanoIndice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePlanoDeContasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'uuid_pessoas' => ['nullable', 'array'],
            'uuid_pessoas.*' => ['uuid', new ExistsEmpresaPessoaUuid()],

            'natureza_da_conta' => ['required', 'integer', 'between:1,4'],
            'indice' => [
                'required',
                'string',
                'max:20',
                new ValidPlanoIndice($this->resolveRouteUuid()),
                Rule::unique('plano_de_contas', 'indice')
                    ->ignore($this->resolveRouteUuid(), 'uuid')
                    ->whereNull('deleted_at'),
            ],
            'indice_cosif' => ['nullable', 'string', 'max:30'],
            'indice_contabilidade' => ['nullable', 'string', 'max:30'],
            'descricao' => ['required', 'string'],
            'conta_sintetica' => ['required', 'boolean'],
            'conta_fluxo' => ['required', 'boolean'],
            'conta_bancaria' => ['sometimes', 'boolean'],
            'saldo_inicial' => ['nullable', 'numeric'],
            'data_saldo_inicial' => ['nullable', 'date'],

            'saldos_iniciais' => ['nullable', 'array'],
            'saldos_iniciais.*.uuid_pessoa' => ['required', 'uuid', new ExistsEmpresaPessoaUuid()],
            'saldos_iniciais.*.saldo_inicial' => ['required', 'numeric'],
            'saldos_iniciais.*.data_saldo_inicial' => ['required', 'date'],

            'dados_bancarios' => ['nullable', 'array'],
            'dados_bancarios.*.uuid' => ['nullable', 'uuid'],
            'dados_bancarios.*.banco_uuid' => ['nullable', 'uuid', 'exists:banco,uuid'],
            'dados_bancarios.*.agencia' => ['nullable', 'string', 'max:20'],
            'dados_bancarios.*.agencia_digito' => ['nullable', 'string', 'max:5'],
            'dados_bancarios.*.conta' => ['nullable', 'string', 'max:30'],
            'dados_bancarios.*.conta_digito' => ['nullable', 'string', 'max:5'],
            'dados_bancarios.*.data_saldo_inicial' => ['nullable', 'date'],
            'dados_bancarios.*.saldo_inicial' => ['nullable', 'numeric'],
            'dados_bancarios_deleted_uuids' => ['nullable', 'array'],
            'dados_bancarios_deleted_uuids.*' => ['uuid'],

            'dados_bancarios_uuid' => ['nullable', 'uuid'],
            'banco_uuid' => ['nullable', 'uuid', 'exists:banco,uuid'],
            'agencia' => ['nullable', 'string', 'max:20'],
            'agencia_digito' => ['nullable', 'string', 'max:5'],
            'conta' => ['nullable', 'string', 'max:30'],
            'conta_digito' => ['nullable', 'string', 'max:5'],

            'ativo' => ['required', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $dados = $this->input('dados_bancarios');

        if (is_array($dados) && $this->isAssociative($dados)) {
            $this->merge([
                'dados_bancarios' => [$dados],
            ]);
        }
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $data = $this->all();

            if (
                ($data['conta_sintetica'] ?? false) &&
                ($data['conta_fluxo'] ?? false)
            ) {
                $validator->errors()->add(
                    'conta_fluxo',
                    'Conta sintética não pode ser conta fluxo.'
                );
            }

            $hasArrayDados = !empty($data['dados_bancarios']) && is_array($data['dados_bancarios']);
            $hasFlatDados = $this->hasFlatBankData($data);

            if (($data['conta_bancaria'] ?? false) && !$hasArrayDados && !$hasFlatDados) {
                $validator->errors()->add(
                    'dados_bancarios',
                    'Dados bancários são obrigatórios para contas do tipo Banco.'
                );
            }

            if ($hasFlatDados && empty($data['banco_uuid'])) {
                $validator->errors()->add(
                    'banco_uuid',
                    'Banco é obrigatório quando dados bancários são informados.'
                );
            }

            if ($hasArrayDados && ($data['conta_bancaria'] ?? false)) {
                foreach ($data['dados_bancarios'] as $index => $item) {
                    if (!is_array($item)) {
                        continue;
                    }

                    if (empty($item['banco_uuid'])) {
                        $validator->errors()->add(
                            "dados_bancarios.{$index}.banco_uuid",
                            'Banco é obrigatório para cada registro de dados bancários.'
                        );
                    }
                }
            }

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

    private function hasFlatBankData(array $data): bool
    {
        $fields = [
            'dados_bancarios_uuid',
            'banco_uuid',
            'agencia',
            'agencia_digito',
            'conta',
            'conta_digito',
            'data_saldo_inicial',
            'saldo_inicial',
        ];

        foreach ($fields as $field) {
            if (!array_key_exists($field, $data)) {
                continue;
            }

            $value = $data[$field];

            if ($value !== null && $value !== '') {
                return true;
            }
        }

        return false;
    }

    private function isAssociative(array $value): bool
    {
        if ($value === []) {
            return false;
        }

        return array_keys($value) !== range(0, count($value) - 1);
    }

    private function resolveRouteUuid(): ?string
    {
        return $this->route('uuid')
            ?? $this->route('plano_de_conta')
            ?? $this->route('planoDeConta');
    }
}
