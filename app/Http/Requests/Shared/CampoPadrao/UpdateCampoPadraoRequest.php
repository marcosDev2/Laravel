<?php

namespace App\Http\Requests\Shared\CampoPadrao;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCampoPadraoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'dados_json_controladoria' => ['sometimes', 'nullable', 'array'],
            'dados_json_crm' => ['sometimes', 'nullable', 'array'],
        ];
    }
}
