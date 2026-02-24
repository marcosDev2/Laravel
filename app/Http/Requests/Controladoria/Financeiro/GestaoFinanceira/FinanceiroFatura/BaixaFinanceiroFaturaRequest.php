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
            'valor_pago' => ['sometimes', 'numeric', 'min:0'],
            'data_baixa' => ['nullable', 'date'],
            'conta_fluxo_uuid' => ['sometimes', 'nullable', 'uuid'],
            'juros' => ['nullable', 'numeric', 'min:0'],
            'multa' => ['nullable', 'numeric', 'min:0'],
            'desconto' => ['nullable', 'numeric', 'min:0'],
            'adiantamentos' => ['sometimes', 'array', 'min:1'],
            'adiantamentos.*.uuid' => ['required_with:adiantamentos', 'uuid'],
            'adiantamentos.*.valor' => ['required_with:adiantamentos', 'numeric', 'gt:0'],
            'adiantamentos.*.descricao' => ['nullable', 'string'],
            'faturas' => ['sometimes', 'array', 'min:1'],
            'faturas.*.uuid' => ['required_with:faturas', 'uuid'],
            'faturas.*.valor_pago' => ['nullable', 'numeric', 'min:0'],
            'faturas.*.data_baixa' => ['nullable', 'date'],
            'faturas.*.conta_fluxo_uuid' => ['sometimes', 'nullable', 'uuid'],
            'faturas.*.juros' => ['nullable', 'numeric', 'min:0'],
            'faturas.*.multa' => ['nullable', 'numeric', 'min:0'],
            'faturas.*.desconto' => ['nullable', 'numeric', 'min:0'],
            'faturas.*.adiantamentos' => ['sometimes', 'array', 'min:1'],
            'faturas.*.adiantamentos.*.uuid' => ['required_with:faturas.*.adiantamentos', 'uuid'],
            'faturas.*.adiantamentos.*.valor' => ['required_with:faturas.*.adiantamentos', 'numeric', 'gt:0'],
            'faturas.*.adiantamentos.*.descricao' => ['nullable', 'string'],
        ];
    }
}
