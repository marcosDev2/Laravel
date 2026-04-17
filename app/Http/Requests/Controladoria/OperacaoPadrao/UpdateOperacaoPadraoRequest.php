<?php

namespace App\Http\Requests\Controladoria\OperacaoPadrao;

use App\Rules\Crm\ExistsEmpresaPessoaUuid;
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
            'empresas.*.uuid' => ['nullable', 'uuid'],
            'empresas.*.historico_uuid' => ['required', 'uuid'],
            'empresas.*.uuid_pessoa' => ['required', 'uuid', new ExistsEmpresaPessoaUuid()],
            'empresas.*.centro_de_custo_uuid' => ['nullable', 'uuid'],
        ];
    }
}
