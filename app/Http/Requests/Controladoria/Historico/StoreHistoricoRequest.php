<?php

namespace App\Http\Requests\Controladoria\Historico;

use Illuminate\Foundation\Http\FormRequest;

class StoreHistoricoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Support single company via 'empresa_uuid' or multiple via 'uuid_empresa' array
            'empresa_uuid' => ['nullable', 'uuid'],
            'uuid_empresa' => ['nullable', 'array'],
            'uuid_empresa.*' => ['uuid'],
            'descricao' => ['required', 'string'],
            'conta_debito_indice' => ['nullable', 'string'],
            'conta_credito_indice' => ['nullable', 'string'],
            'created_by' => ['nullable', 'integer'],
            'ativo' => ['sometimes', 'boolean'],
        ];
    }
}
