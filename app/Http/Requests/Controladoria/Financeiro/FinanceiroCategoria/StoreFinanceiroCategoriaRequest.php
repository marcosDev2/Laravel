<?php

namespace App\Http\Requests\Controladoria\Financeiro\FinanceiroCategoria;

use App\Enums\HistoricoTipo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class StoreFinanceiroCategoriaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'descricao' => 'required|string',
            'tipo' => ['required', new Enum(HistoricoTipo::class)],
            'historico_uuid' => ['required', 'uuid', Rule::exists('historico', 'uuid')],
            'ativo' => 'sometimes|boolean',
        ];
    }
}
