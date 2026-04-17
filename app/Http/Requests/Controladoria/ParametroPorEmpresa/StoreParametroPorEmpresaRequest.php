<?php

namespace App\Http\Requests\Controladoria\ParametroPorEmpresa;

use App\Rules\Crm\ExistsEmpresaPessoaUuid;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreParametroPorEmpresaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'uuid_pessoa' => [
                'required',
                'uuid',
                new ExistsEmpresaPessoaUuid(),
                Rule::unique('parametros_por_empresas', 'uuid_pessoa')->whereNull('deleted_at'),
            ],
            'conta_fluxo_uuid' => ['nullable', 'uuid', 'exists:plano_de_contas,uuid'],
            'taxa_juros' => ['required', 'numeric', 'min:0'],
            'taxa_multa' => ['required', 'numeric', 'min:0'],
            'tipo_juros' => ['required', 'string', 'size:1', 'in:S,C'],
        ];
    }
}
