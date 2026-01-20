<?php

namespace App\Http\Requests\Controladoria\OperacaoPadrao;

use Illuminate\Foundation\Http\FormRequest;

class UpdateOperacaoPadraoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'descricao' => ['sometimes', 'string'],
            'ativo' => ['sometimes', 'boolean'],
            'precisa_fluxo' => ['sometimes', 'boolean'],
            'empresas' => ['sometimes', 'array', 'min:1'],
            'empresas.*.uuid' => ['required', 'uuid'],
            'empresas.*.historico_uuid' => ['required', 'uuid'],
            'empresas.*.empresa_uuid' => ['required', 'uuid'],
            'empresas.*.centro_de_custo_uuid' => ['nullable', 'uuid'],
        ];
    }
}
