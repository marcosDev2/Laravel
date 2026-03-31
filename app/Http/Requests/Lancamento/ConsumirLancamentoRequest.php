<?php

namespace App\Http\Requests\Lancamento;

use Illuminate\Foundation\Http\FormRequest;

class ConsumirLancamentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'produto_uuid' => ['required', 'uuid'],
            'lancamento_uuid' => ['required', 'uuid'],
        ];
    }
}
