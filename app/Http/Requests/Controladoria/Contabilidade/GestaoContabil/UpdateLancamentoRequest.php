<?php

namespace App\Http\Requests\Controladoria\Contabilidade\GestaoContabil;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLancamentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'empresa_uuid' => ['sometimes', 'uuid', Rule::exists('pessoa.empresa', 'uuid')],
            'pessoa_uuid' => ['sometimes', 'nullable', 'uuid', Rule::exists('pessoa.pessoa', 'uuid')],
            'valor' => ['sometimes', 'numeric', 'min:0.01'],
            'data_lancamento' => ['sometimes', 'date'],
            'documento' => ['sometimes', 'nullable', 'string', 'max:120'],
            'historico_uuid' => ['sometimes', 'nullable', 'uuid', Rule::exists('controladoria.historico', 'uuid')],
            'conta_debito_uuid' => ['sometimes', 'nullable', 'uuid', Rule::exists('controladoria.plano_de_contas', 'uuid')],
            'conta_credito_uuid' => ['sometimes', 'nullable', 'uuid', Rule::exists('controladoria.plano_de_contas', 'uuid')],
            'centro_custo_uuid' => ['sometimes', 'nullable', 'uuid', Rule::exists('controladoria.centro_de_custo', 'uuid')],
            'conta_fluxo_uuid' => ['sometimes', 'nullable', 'uuid', Rule::exists('controladoria.plano_de_contas', 'uuid')],
        ];
    }
}
