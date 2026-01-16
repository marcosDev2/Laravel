<?php

namespace App\Http\Requests\Pessoa\Empresa;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEmpresaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ativo' => [
                'boolean',
            ],
        ];
    }
}
