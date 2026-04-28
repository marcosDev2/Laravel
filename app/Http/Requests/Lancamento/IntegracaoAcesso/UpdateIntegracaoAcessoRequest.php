<?php

namespace App\Http\Requests\Lancamento\IntegracaoAcesso;

use Illuminate\Validation\Rule;

class UpdateIntegracaoAcessoRequest extends IntegracaoAcessoRequest
{
    public function rules(): array
    {
        return [
            'pessoa_uuid' => ['sometimes', 'uuid', Rule::exists('transportadora', 'pessoa_uuid')],
            'produto_codigo' => [
                'sometimes',
                'string',
                'max:80',
                Rule::exists(config('database.default').'.comercial.produto_servicos', 'codigo')
                    ->where('ativo', true)
                    ->whereNull('deleted_at'),
            ],
            'emitente_uuids' => ['sometimes', 'array', 'size:1'],
            'emitente_uuids.*' => ['required', 'uuid', 'distinct', Rule::exists('empresa', 'pessoa_uuid')],
            'parametros' => ['sometimes', 'array'],
            'parametros.*' => ['nullable'],
            'ativo' => ['sometimes', 'boolean'],
        ];
    }
}
