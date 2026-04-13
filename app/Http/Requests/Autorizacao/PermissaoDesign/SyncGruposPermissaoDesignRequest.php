<?php

namespace App\Http\Requests\Autorizacao\PermissaoDesign;

use App\Rules\Autorizacao\GrupoPermissaoDisponivelParaContexto;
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
            'grupo_uuids' => 'present|array',
            'grupo_uuids.*' => [
                'string',
                'exists:pgsql.autorizacao.permissao_grupo,uuid',
                new GrupoPermissaoDisponivelParaContexto(),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'grupo_uuids.present' => 'O campo grupos deve estar presente.',
            'grupo_uuids.array' => 'Os grupos devem ser um array.',
            'grupo_uuids.*.exists' => 'Um ou mais grupos não foram encontrados.',
        ];
    }
}
