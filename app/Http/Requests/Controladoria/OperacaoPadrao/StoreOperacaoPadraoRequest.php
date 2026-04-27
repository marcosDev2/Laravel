<?php

namespace App\Http\Requests\Controladoria\OperacaoPadrao;

use App\Rules\Crm\ExistsEmpresaPessoaUuid;
use Illuminate\Foundation\Http\FormRequest;

class StoreOperacaoPadraoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'descricao' => ['required', 'string'],
            'precisa_fluxo' => ['sometimes', 'boolean'],
            'empresas' => ['required', 'array', 'min:1'],
            'empresas.*.uuid_pessoa' => ['required', 'uuid', new ExistsEmpresaPessoaUuid()],
            'empresas.*.historico_uuid' => ['required', 'uuid'],
            'empresas.*.centro_de_custo_uuid' => ['nullable', 'uuid'],
        ];
    }
}
