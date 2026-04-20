<?php

namespace App\Http\Requests\Autorizacao\PermissaoGrupo;

use App\Services\Autorizacao\PermissaoGrupoAccessService;
use Illuminate\Foundation\Http\FormRequest;

class SyncPermissoesDesignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return app(PermissaoGrupoAccessService::class)->currentUserIsSuperAdmin();
    }

    public function rules(): array
    {
        return [
            'permissao_design_ids' => ['present', 'array'],
            'permissao_design_ids.*' => ['required', 'uuid', 'exists:' . config('database.default') . '.autorizacao.permissao_design,uuid'],
        ];
    }

    public function messages(): array
    {
        return [
            'permissao_design_ids.present' => 'É necessário informar o campo de permissões de design.',
            'permissao_design_ids.array' => 'As permissões de design devem ser um array.',
            'permissao_design_ids.*.uuid' => 'Cada permissão de design deve ser um UUID válido.',
            'permissao_design_ids.*.exists' => 'A permissão de design informada não existe.',
        ];
    }
}
