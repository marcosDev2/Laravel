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
            'tipo' => ['nullable', 'required_without:historico_uuid', new Enum(HistoricoTipo::class)],
            'historico_uuid' => ['nullable', 'uuid', Rule::exists('historico', 'uuid')],
            'ativo' => 'sometimes|boolean',
        ];
    }
}
