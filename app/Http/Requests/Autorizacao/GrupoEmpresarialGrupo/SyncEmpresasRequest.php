<?php

namespace App\Http\Requests\Autorizacao\GrupoEmpresarialGrupo;

use App\Rules\Autorizacao\PessoaPodeVincularGrupoEmpresarial;
use Illuminate\Foundation\Http\FormRequest;

class SyncEmpresasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pessoa_uuids' => ['required', 'array'],
            'pessoa_uuids.*' => [
                'bail',
                'required',
                'uuid',
                'distinct',
                'exists:' . config('database.default') . '.crm.pessoa,uuid',
                new PessoaPodeVincularGrupoEmpresarial(
                    grupoEmpresarialGrupoUuid: $this->route('id')
                ),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'pessoa_uuids.required' => 'É necessário informar as empresas.',
            'pessoa_uuids.array' => 'As empresas devem ser um array.',
            'pessoa_uuids.*.uuid' => 'Cada empresa deve ser um UUID válido.',
            'pessoa_uuids.*.distinct' => 'Não é permitido repetir pessoa.',
            'pessoa_uuids.*.exists' => 'A pessoa informada não foi encontrada.',
        ];
    }
}
