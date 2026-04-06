<?php

namespace App\Http\Requests\Controladoria\Financeiro\GestaoFinanceira\PrevisaoDespesa;

use Illuminate\Foundation\Http\FormRequest;

class EfetivarPrevisaoDespesaCompetenciaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data_emissao' => ['required', 'date'],
            'valor' => ['required', 'numeric', 'gt:0'],
        ];
    }
}
