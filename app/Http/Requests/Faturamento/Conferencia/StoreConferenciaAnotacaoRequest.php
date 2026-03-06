<?php

namespace App\Http\Requests\Faturamento\Conferencia;

use Illuminate\Foundation\Http\FormRequest;

class StoreConferenciaAnotacaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'anotacao' => ['required', 'string'],
            'data' => ['nullable', 'date'],
        ];
    }
}
