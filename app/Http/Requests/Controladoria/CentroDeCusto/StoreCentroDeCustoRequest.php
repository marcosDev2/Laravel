<?php

namespace App\Http\Requests\Controladoria\CentroDeCusto;

use Illuminate\Foundation\Http\FormRequest;

class StoreCentroDeCustoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'empresa_uuid' => ['nullable', 'uuid'],
            'descricao' => ['required', 'string'],
            'ativo' => ['sometimes', 'boolean'],
        ];
    }
}
