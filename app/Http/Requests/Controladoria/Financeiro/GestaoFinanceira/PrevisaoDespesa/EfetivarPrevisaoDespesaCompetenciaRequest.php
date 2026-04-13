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
            'documento' => ['required', 'string', 'max:255'],
            'serie' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'documento.required' => 'Informe o documento na efetivacao.',
            'serie.required' => 'Informe a serie na efetivacao.',
        ];
    }
}
