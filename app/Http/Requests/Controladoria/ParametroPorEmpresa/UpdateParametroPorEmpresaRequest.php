<?php

namespace App\Http\Requests\Controladoria\ParametroPorEmpresa;

use App\Rules\Crm\ExistsEmpresaPessoaUuid;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateParametroPorEmpresaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $uuid = (string) $this->route('parametro_por_empresa');

        return [
            'uuid_pessoa' => [
                'sometimes',
                'uuid',
                new ExistsEmpresaPessoaUuid(),
                Rule::unique('parametros_por_empresas', 'uuid_pessoa')
                    ->ignore($uuid, 'uuid')
                    ->whereNull('deleted_at'),
            ],
            'conta_fluxo_uuid' => ['sometimes', 'nullable', 'uuid', 'exists:plano_de_contas,uuid'],
            'taxa_juros' => ['sometimes', 'numeric', 'min:0'],
            'taxa_multa' => ['sometimes', 'numeric', 'min:0'],
            'tipo_juros' => ['sometimes', 'string', 'size:1', 'in:S,C'],
        ];
    }
}
