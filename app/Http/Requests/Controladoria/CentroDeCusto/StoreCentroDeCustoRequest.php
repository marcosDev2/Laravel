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
            'empresa_uuids' => ['nullable', 'array'],
            'empresa_uuids.*' => ['uuid'],
            'descricao' => ['required', 'string'],
            'ativo' => ['sometimes', 'boolean'],
        ];
    }
}
