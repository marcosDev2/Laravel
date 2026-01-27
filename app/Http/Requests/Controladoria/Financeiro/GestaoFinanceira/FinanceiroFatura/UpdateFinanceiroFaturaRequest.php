<?php

namespace App\Http\Requests\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Enums\HistoricoTipo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateFinanceiroFaturaRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'uuid' => 'sometimes|nullable|string',
            'empresa_id' => 'sometimes|nullable|integer',
            'pessoa_id' => 'sometimes|nullable|integer',
            'historico_id' => 'sometimes|nullable|integer',
            'categoria_financeira_id' => 'sometimes|nullable|integer',
            'centro_custo_id' => 'sometimes|nullable|integer',
            'conta_fluxo_id' => 'sometimes|nullable|integer',
            'tipo' => ['sometimes', 'nullable', new Enum(HistoricoTipo::class)],
            'adiantamento' => 'sometimes|boolean',
            'documento' => 'sometimes|nullable|string',
            'serie' => 'sometimes|nullable|string',
            'emissao' => 'sometimes|nullable|string',
            'lancamento' => 'sometimes|nullable|string',
            'vencimento' => 'sometimes|nullable|date',
            'numero_parcela' => 'sometimes|nullable|integer',
            'total_parcelas' => 'sometimes|nullable|integer',
            'valor' => 'sometimes|nullable|numeric',
            'observacao' => 'sometimes|nullable|string',
            'status' => 'sometimes|nullable|string|max:1',
        ];
    }
}
