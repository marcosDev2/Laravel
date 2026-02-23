<?php

namespace App\Http\Requests\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEstornoAdiantamentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'financeiro_fatura_baixa_uuid' => ['required', 'uuid', Rule::exists('financeiro_fatura', 'uuid')],
            'valor' => ['prohibited'],
            'descricao' => ['nullable', 'string'],
        ];
    }
}
