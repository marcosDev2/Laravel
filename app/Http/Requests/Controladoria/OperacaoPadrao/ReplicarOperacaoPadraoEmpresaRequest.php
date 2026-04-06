<?php

namespace App\Http\Requests\Controladoria\OperacaoPadrao;

use Illuminate\Foundation\Http\FormRequest;

class ReplicarOperacaoPadraoEmpresaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'empresa_base_uuid' => ['required', 'uuid', 'different:empresa_destino_uuid'],
            'empresa_destino_uuid' => ['required', 'uuid', 'different:empresa_base_uuid'],
        ];
    }
}
