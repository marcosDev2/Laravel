<?php

namespace App\Http\Requests\Controladoria\CentroDeCusto;

use App\Rules\Crm\ExistsEmpresaPessoaUuid;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCentroDeCustoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'uuid_pessoas' => ['sometimes', 'array'],
            'uuid_pessoas.*' => ['uuid', new ExistsEmpresaPessoaUuid()],
            'descricao' => ['sometimes', 'string'],
            'ativo' => ['sometimes', 'boolean'],
        ];
    }
}
