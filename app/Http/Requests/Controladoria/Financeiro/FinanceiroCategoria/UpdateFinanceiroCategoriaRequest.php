<?php

namespace App\Http\Requests\Controladoria\Financeiro\FinanceiroCategoria;

use App\Enums\HistoricoTipo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UpdateFinanceiroCategoriaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'descricao' => 'sometimes|string',
            'tipo' => ['sometimes', 'nullable', new Enum(HistoricoTipo::class)],
            'historico_uuid' => ['sometimes', 'nullable', 'uuid', Rule::exists('historico', 'uuid')],
            'ativo' => 'sometimes|boolean',
        ];
    }
}
