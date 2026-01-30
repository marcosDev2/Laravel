<?php

namespace App\Http\Requests\Controladoria\Financeiro\StatusFaturaPersonalizado;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStatusFaturaPersonalizadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'descricao' => 'required|string|max:255',
        ];
    }
}
