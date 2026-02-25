<?php

namespace App\Http\Requests\Autorizacao\PermissaoDesign;

use Illuminate\Foundation\Http\FormRequest;

class SyncGruposPermissaoDesignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'grupo_uuids' => 'required|array|min:0',
            'grupo_uuids.*' => 'string|exists:pgsql.autorizacao.permissao_grupo,uuid',
        ];
    }

    public function messages(): array
    {
        return [
            'grupo_uuids.required' => 'O campo grupos é obrigatório.',
            'grupo_uuids.array' => 'Os grupos devem ser um array.',
            'grupo_uuids.*.exists' => 'Um ou mais grupos não foram encontrados.',
        ];
    }
}
