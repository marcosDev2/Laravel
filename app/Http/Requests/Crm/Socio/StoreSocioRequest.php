<?php

namespace App\Http\Requests\Crm\Socio;

use Illuminate\Foundation\Http\FormRequest;

class StoreSocioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pessoa_uuid' => ['required', 'exists:pessoa,uuid'],
        ];
    }

    public function messages(): array
    {
        return [
            'pessoa_uuid.required' => 'A pessoa é obrigatória.',
            'pessoa_uuid.exists' => 'Pessoa não encontrada.',
        ];
    }
}