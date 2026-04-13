<?php

namespace App\Http\Requests\Auth\User;

use App\Models\User;
use App\Services\Autorizacao\PermissaoGrupoAccessService;
use Illuminate\Foundation\Http\FormRequest;

class SyncPermissoesNegadasRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();
        $target = User::query()->with('gruposPermissao')->where('uuid', $this->route('id'))->first();

        if ($actor instanceof User && $target instanceof User) {
            abort_unless(
                app(PermissaoGrupoAccessService::class)->userPodeAcessarUsuario($actor, $target),
                404
            );
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'permissao_ids' => ['present', 'array'],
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
