<?php

namespace App\Http\Requests\Controladoria\CentroDeCusto;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCentroDeCustoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'empresas_uuid' => ['sometimes', 'array'],
            'empresas_uuid.*' => ['uuid'],
            'descricao' => ['sometimes', 'string'],
            'ativo' => ['sometimes', 'boolean'],
        ];
    }
}
