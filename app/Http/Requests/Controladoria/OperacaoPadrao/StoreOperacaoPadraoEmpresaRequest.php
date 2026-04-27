<?php

namespace App\Http\Requests\Controladoria\OperacaoPadrao;

use App\Rules\Crm\ExistsEmpresaPessoaUuid;
use Illuminate\Foundation\Http\FormRequest;

class StoreOperacaoPadraoEmpresaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'operacao_padrao_uuid' => ['required', 'uuid'],
            'uuid_pessoa' => ['required', 'uuid', new ExistsEmpresaPessoaUuid()],
            'historico_uuid' => ['required', 'uuid'],
            'centro_de_custo_uuid' => ['nullable', 'uuid'],
            'conta_fluxo_uuid' => ['nullable', 'uuid'],
            'ativo' => ['sometimes', 'boolean'],
        ];
    }
}
