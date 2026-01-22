<?php

namespace App\Http\Requests\Crm\Socio;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSocioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Por enquanto não há campos específicos para atualizar
        ];
    }

    public function messages(): array
    {
        return [
            // Mensagens de erro se necessário
        ];
    }
}