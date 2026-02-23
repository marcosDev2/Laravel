<?php

namespace App\Http\Requests\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use Illuminate\Foundation\Http\FormRequest;

class BaixaFinanceiroFaturaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'valor_pago' => ['required_without:faturas', 'numeric', 'gt:0'],
            'data_baixa' => ['nullable', 'date'],
            'juros' => ['nullable', 'numeric', 'min:0'],
            'multa' => ['nullable', 'numeric', 'min:0'],
            'desconto' => ['nullable', 'numeric', 'min:0'],
            'faturas' => ['sometimes', 'array', 'min:1'],
            'faturas.*.uuid' => ['required_with:faturas', 'uuid'],
            'faturas.*.valor_pago' => ['required_with:faturas', 'numeric', 'gt:0'],
            'faturas.*.data_baixa' => ['nullable', 'date'],
            'faturas.*.juros' => ['nullable', 'numeric', 'min:0'],
            'faturas.*.multa' => ['nullable', 'numeric', 'min:0'],
            'faturas.*.desconto' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
