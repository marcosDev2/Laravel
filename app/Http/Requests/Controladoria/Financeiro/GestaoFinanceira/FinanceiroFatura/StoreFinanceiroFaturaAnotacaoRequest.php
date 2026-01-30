<?php

namespace App\Http\Requests\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use Illuminate\Foundation\Http\FormRequest;

class StoreFinanceiroFaturaAnotacaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'anotacao' => 'required|string',
            'usuario_anotacao' => 'nullable|string',
        ];
    }
}
