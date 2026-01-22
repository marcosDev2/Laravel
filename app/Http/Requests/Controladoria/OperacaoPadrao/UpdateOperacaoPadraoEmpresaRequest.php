<?php

namespace App\Http\Requests\Controladoria\OperacaoPadrao;

use Illuminate\Foundation\Http\FormRequest;

class UpdateOperacaoPadraoEmpresaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'historico_uuid' => ['required', 'uuid'],
            'centro_de_custo_uuid' => ['nullable', 'uuid'],
            'conta_fluxo_uuid' => ['nullable', 'uuid'],
            'ativo' => ['sometimes', 'boolean'],
        ];
    }
}
