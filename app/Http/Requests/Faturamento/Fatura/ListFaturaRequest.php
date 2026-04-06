<?php

namespace App\Http\Requests\Faturamento\Fatura;

use Illuminate\Foundation\Http\FormRequest;

class ListFaturaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pessoa_uuid' => ['nullable', 'uuid'],
            'produto_servicos_uuid' => ['nullable', 'uuid'],
            'tipo_faturamento_uuid' => ['nullable', 'uuid'],
            'status' => ['nullable', 'string', 'max:20'],
            'tipo' => ['nullable', 'string', 'max:20'],
            'regra_origem' => ['nullable', 'string', 'max:20'],
            'financeiro_integrado' => ['nullable', 'boolean'],
            'data_inicio' => ['nullable', 'date'],
            'data_fim' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
