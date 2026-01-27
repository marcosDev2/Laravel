<?php

namespace App\Http\Requests\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Enums\HistoricoTipo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class StoreFinanceiroFaturaRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'pessoa_uuid' => 'uuid',
            'documento' => 'required|string|max:255',
            'serie' => 'nullable|string|max:255',
            'data_emissao' => 'required|date',
            'data_lancamento' => 'required|date',
            'parcelas' => 'required|array|min:1',
            'parcelas.*.data_vencimento' => 'required|date',
            'parcelas.*.valor' => 'required|numeric|min:0',
            'parcelas.*.observacao' => 'nullable|string',
            'historico_uuid' => ['uuid'],
            'tipo' => ['sometimes', new Enum(HistoricoTipo::class)],
            'adiantamento' => ['sometimes', 'boolean'],
            'centro_custo_uuid' => ['uuid'],
            'conta_fluxo_uuid' => ['uuid'],
            'categoria_financeira_uuid' => ['uuid'],
            'empresa_uuid' => ['uuid'],
        ];
    }
}
