<?php

namespace App\Http\Requests\Faturamento\Fatura;

use Illuminate\Foundation\Http\FormRequest;

class GenerateFaturaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data_referencia' => ['nullable', 'date'],
            'pessoa_uuid' => ['nullable', 'uuid'],
            'produto_servicos_uuid' => ['nullable', 'uuid'],
            'simular' => ['nullable', 'boolean'],
        ];
    }
}
