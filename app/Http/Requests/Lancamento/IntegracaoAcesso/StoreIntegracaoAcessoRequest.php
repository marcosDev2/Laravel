<?php

namespace App\Http\Requests\Lancamento\IntegracaoAcesso;

use Illuminate\Validation\Rule;

class StoreIntegracaoAcessoRequest extends IntegracaoAcessoRequest
{
    public function rules(): array
    {
        return [
            'pessoa_uuid' => ['required', 'uuid', Rule::exists('transportadora', 'pessoa_uuid')],
            'produto_codigo' => [
                'required',
                'string',
                'max:80',
                Rule::exists(config('database.default').'.comercial.produto_servicos', 'codigo')
                    ->where('ativo', true)
                    ->whereNull('deleted_at'),
            ],
            'emitente_uuids' => ['required', 'array', 'size:1'],
            'emitente_uuids.*' => ['required', 'uuid', 'distinct', Rule::exists('empresa', 'pessoa_uuid')],
            'parametros' => ['required', 'array'],
            'parametros.*' => ['nullable'],
            'ativo' => ['sometimes', 'boolean'],
        ];
    }
}
