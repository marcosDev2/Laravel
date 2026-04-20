<?php

namespace App\Http\Requests\Controladoria\Contabilidade\GestaoContabil;

use App\Rules\Crm\ExistsEmpresaPessoaUuid;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContabilizacaoTesteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'uuid_pessoa' => ['required', 'uuid', new ExistsEmpresaPessoaUuid()],
            'valor_a_contabilizar' => ['required', 'numeric', 'gt:0'],
            'pessoa_uuid' => ['nullable', 'uuid', Rule::exists('pessoa', 'uuid')],
            'documento' => ['nullable', 'string', 'max:120'],
            'data_lancamento' => ['nullable', 'date'],
        ];
    }
}
