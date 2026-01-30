<?php

namespace App\Http\Requests\Controladoria\Financeiro\Relatorios;

use Illuminate\Foundation\Http\FormRequest;

class RelatorioFluxoDiarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ];
    }
}
