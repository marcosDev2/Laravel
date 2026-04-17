<?php

namespace App\Http\Requests\Controladoria\Historico;

use App\Rules\Crm\ExistsEmpresaPessoaUuid;
use Illuminate\Foundation\Http\FormRequest;

class UpdateHistoricoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'uuid_pessoas' => ['required', 'array'],
            'uuid_pessoas.*' => ['uuid', new ExistsEmpresaPessoaUuid()],
            'descricao' => ['sometimes', 'string'],
            'conta_debito_indice' => ['required', 'string'],
            'conta_credito_indice' => ['required', 'string'],
            'tipo' => ['sometimes', 'integer', 'in:0,1,2'],
            'created_by' => ['nullable', 'integer'],
            'ativo' => ['sometimes', 'boolean'],
        ];
    }
}
