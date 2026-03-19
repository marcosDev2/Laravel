<?php

namespace App\Http\Requests\Controladoria\ParametroPorEmpresa;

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
            'empresa_uuid' => [
                'required',
                'uuid',
                'exists:empresa,uuid',
                Rule::unique('parametros_por_empresas', 'empresa_uuid')->whereNull('deleted_at'),
            ],
            'conta_fluxo_uuid' => ['nullable', 'uuid', 'exists:plano_de_contas,uuid'],
            'taxa_juros' => ['required', 'numeric', 'min:0'],
            'taxa_multa' => ['required', 'numeric', 'min:0'],
            'tipo_juros' => ['required', 'string', 'size:1', 'in:S,C'],
        ];
    }
}
