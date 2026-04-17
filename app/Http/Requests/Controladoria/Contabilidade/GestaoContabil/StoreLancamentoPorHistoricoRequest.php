<?php

namespace App\Http\Requests\Controladoria\Contabilidade\GestaoContabil;

use App\Rules\Crm\ExistsEmpresaPessoaUuid;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLancamentoPorHistoricoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'uuid_pessoa' => ['required', 'uuid', new ExistsEmpresaPessoaUuid()],
            'pessoa_uuid' => ['nullable', 'uuid', Rule::exists('pessoa', 'uuid')],
            'valor' => ['required', 'numeric', 'min:0.01'],
            'data_lancamento' => ['required', 'date'],
            'documento' => ['nullable', 'string', 'max:120'],
            'historico_uuid' => ['required', 'uuid', Rule::exists('historico', 'uuid')],
        ];
    }
}
