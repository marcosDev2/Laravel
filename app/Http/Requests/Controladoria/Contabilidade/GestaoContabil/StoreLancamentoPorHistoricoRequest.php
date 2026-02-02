<?php

namespace App\Http\Requests\Controladoria\Contabilidade\GestaoContabil;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLancamentoPorHistoricoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'empresa_uuid' => ['required', 'uuid', Rule::exists('empresa', 'uuid')],
            'pessoa_uuid' => ['nullable', 'uuid', Rule::exists('pessoa', 'uuid')],
            'valor' => ['required', 'numeric', 'min:0.01'],
            'data_lancamento' => ['required', 'date'],
            'documento' => ['nullable', 'string', 'max:120'],
            'historico_uuid' => ['required', 'uuid', Rule::exists('historico', 'uuid')],
            'centro_custo_uuid' => ['nullable', 'uuid', Rule::exists('centro_de_custo', 'uuid')],
            'conta_fluxo_uuid' => ['nullable', 'uuid', Rule::exists('plano_de_contas', 'uuid')],
        ];
    }
}
