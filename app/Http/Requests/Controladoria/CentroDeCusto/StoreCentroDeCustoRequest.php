<?php

namespace App\Http\Requests\Controladoria\CentroDeCusto;

use App\Rules\Crm\ExistsEmpresaPessoaUuid;
use Illuminate\Foundation\Http\FormRequest;

class StoreCentroDeCustoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'uuid_pessoas' => ['nullable', 'array'],
            'uuid_pessoas.*' => ['uuid', new ExistsEmpresaPessoaUuid()],
            'descricao' => ['required', 'string'],
            'ativo' => ['sometimes', 'boolean'],
        ];
    }
}
