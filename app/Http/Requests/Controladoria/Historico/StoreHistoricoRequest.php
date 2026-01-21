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
            'empresa_uuids' => ['required', 'array'],
            'empresa_uuids.*' => ['uuid'],
            'descricao' => ['required', 'string'],
            'conta_debito_indice' => ['required', 'string'],
            'conta_credito_indice' => ['required', 'string'],
            'tipo' => ['nullable', 'integer', 'in:0,1,2'],
            'created_by' => ['nullable', 'integer'],
            'ativo' => ['sometimes', 'boolean'],
        ];
    }
}
