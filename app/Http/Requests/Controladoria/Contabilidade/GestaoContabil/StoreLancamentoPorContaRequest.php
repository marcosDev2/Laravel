<?php

namespace App\Http\Requests\Controladoria\Contabilidade\GestaoContabil;

use App\Rules\Crm\ExistsEmpresaPessoaUuid;
use App\Models\Controladoria\Contabilidade\GestaoContabil\LancamentoDetalhado;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLancamentoPorContaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'uuid_pessoa' => ['required', 'uuid', new ExistsEmpresaPessoaUuid()],
            'pessoa_uuid' => ['nullable', 'uuid', Rule::exists('pessoa', 'uuid')],
            'valor' => ['required_without:detalhes', 'numeric', 'min:0.01'],
            'data_lancamento' => ['required', 'date'],
            'documento' => ['nullable', 'string', 'max:120'],
            'conta_debito_uuid' => ['required_without:detalhes', 'uuid', Rule::exists('plano_de_contas', 'uuid')],
            'conta_credito_uuid' => ['required_without:detalhes', 'uuid', Rule::exists('plano_de_contas', 'uuid')],
            'historico_uuid' => ['nullable', 'uuid', Rule::exists('historico', 'uuid')],
            'detalhes' => ['nullable', 'array', 'min:2'],
            'detalhes.*.conta_uuid' => ['required_with:detalhes', 'uuid', Rule::exists('plano_de_contas', 'uuid')],
            'detalhes.*.tipo_lancamento_detalhado' => [
                'required_with:detalhes',
                Rule::in('D', 'C', 'd', 'c', LancamentoDetalhado::TIPO_DEBITO, LancamentoDetalhado::TIPO_CREDITO),
            ],
            'detalhes.*.valor' => ['required_with:detalhes', 'numeric', 'min:0.01'],
        ];
    }
}
