<?php

namespace App\Http\Requests\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Enums\FaturaStatus;
use App\Enums\HistoricoTipo;
use App\Models\Controladoria\Financeiro\StatusFaturaPersonalizado;
use App\Rules\Crm\ExistsEmpresaPessoaUuid;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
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
            'uuid' => 'sometimes|nullable|uuid',
            'uuid_pessoa' => ['sometimes', 'nullable', 'uuid', new ExistsEmpresaPessoaUuid()],
            'pessoa_uuid' => 'sometimes|nullable|uuid',
            'historico_uuid' => 'sometimes|nullable|uuid',
            'categoria_financeira_uuid' => 'sometimes|nullable|uuid',
            'centro_custo_uuid' => 'sometimes|nullable|uuid',
            'conta_fluxo_uuid' => 'sometimes|nullable|uuid',
            'status_fatura_personalizado_uuid' => [
                'sometimes',
                'nullable',
                'uuid',
                Rule::exists(StatusFaturaPersonalizado::class, 'uuid'),
            ],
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
            'status' => ['sometimes', 'nullable', 'string', 'max:1', new Enum(FaturaStatus::class)],
        ];
    }
}
