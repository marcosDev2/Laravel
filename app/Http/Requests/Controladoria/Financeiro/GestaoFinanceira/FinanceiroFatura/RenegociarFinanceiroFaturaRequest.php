<?php

namespace App\Http\Requests\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use Illuminate\Foundation\Http\FormRequest;

class RenegociarFinanceiroFaturaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'faturas' => ['required', 'array', 'min:1'],
            'faturas.*' => ['required', 'uuid', 'distinct'],
            'taxa' => ['required', 'numeric', 'min:0'],
            'multa' => ['required', 'numeric', 'min:0'],
            'desconto' => ['required', 'numeric', 'min:0'],
            'parcelas' => ['required', 'array', 'min:1'],
            'parcelas.*.data_vencimento' => ['required', 'date'],
            'parcelas.*.valor' => ['required', 'numeric', 'gt:0'],
            'parcelas.*.observacao' => ['nullable', 'string'],
        ];
    }
}
