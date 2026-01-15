<?php

namespace App\Http\Requests\Controladoria\Historico;

use Illuminate\Foundation\Http\FormRequest;

class UpdateHistoricoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'empresa_uuid' => ['nullable', 'uuid'],
            'descricao' => ['sometimes', 'string'],
            'conta_debito_indice' => ['nullable', 'string'],
            'conta_credito_indice' => ['nullable', 'string'],
            'created_by' => ['nullable', 'integer'],
            'ativo' => ['sometimes', 'boolean'],
        ];
    }
}
