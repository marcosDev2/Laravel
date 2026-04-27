<?php

namespace App\Http\Requests\Controladoria\Contabilidade\GestaoContabil;

use App\Rules\Crm\ExistsEmpresaPessoaUuid;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLancamentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $data = $this->input('data');
        if (is_array($data)) {
            $this->merge($data);
        }
    }

    public function rules(): array
    {
        return [
            'uuid_pessoa' => ['sometimes', 'uuid', new ExistsEmpresaPessoaUuid()],
            'pessoa_uuid' => ['sometimes', 'nullable', 'uuid', Rule::exists('pessoa', 'uuid')],
            'valor' => ['sometimes', 'numeric', 'min:0.01'],
            'data_lancamento' => ['sometimes', 'date'],
            'documento' => ['sometimes', 'nullable', 'string', 'max:120'],
            'historico_uuid' => ['sometimes', 'nullable', 'uuid', Rule::exists('historico', 'uuid')],
            'conta_debito_uuid' => ['sometimes', 'nullable', 'uuid', Rule::exists('plano_de_contas', 'uuid')],
            'conta_credito_uuid' => ['sometimes', 'nullable', 'uuid', Rule::exists('plano_de_contas', 'uuid')],
            'detalhes' => ['sometimes', 'array', 'min:2'],
            'detalhes.*.uuid' => ['nullable', 'uuid'],
            'detalhes.*.conta_uuid' => ['nullable', 'uuid', Rule::exists('plano_de_contas', 'uuid')],
            'detalhes.*.tipo_lancamento_detalhado' => [
                'nullable',
                Rule::in('D', 'C', 'd', 'c', 1, 2),
            ],
            'detalhes.*.valor' => ['nullable', 'numeric', 'min:0.01'],
            'detalhes.*.historico_uuid' => ['nullable', 'uuid', Rule::exists('historico', 'uuid')],
        ];
    }
}
