<?php

namespace App\Http\Requests\Shared\CampoPadrao;

use Illuminate\Foundation\Http\FormRequest;

class StoreCampoPadraoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'dados_json_controladoria' => ['nullable', 'array'],
            'dados_json_crm' => ['nullable', 'array'],
        ];
    }
}
