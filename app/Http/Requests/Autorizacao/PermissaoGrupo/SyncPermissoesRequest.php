<?php

namespace App\Http\Requests\Autorizacao\PermissaoGrupo;

use App\Services\Autorizacao\PermissaoGrupoAccessService;
use Illuminate\Foundation\Http\FormRequest;

class SyncPermissoesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return app(PermissaoGrupoAccessService::class)->currentUserIsSuperAdmin();
    }

    public function rules(): array
    {
        return [
            'permissao_ids' => ['present','array'],
            'permissao_ids.*' => ['required', 'uuid', 'exists:' . config('database.default') . '.autorizacao.permissao,uuid'],
        ];
    }

    public function messages(): array
    {
        return [
            'permissao_ids.present' => 'É necessário informar o campo de permissões.',
            'permissao_ids.array' => 'As permissões devem ser um array.',
            'permissao_ids.*.uuid' => 'Cada permissão deve ser um UUID válido.',
            'permissao_ids.*.exists' => 'A permissão informada não existe.',
        ];
    }
}
