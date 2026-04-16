<?php

namespace App\Http\Requests\Auth\User;

use App\Rules\Autorizacao\GrupoEmpresarialDisponivelParaUsuario;
use App\Models\User;
use App\Services\Autorizacao\PermissaoGrupoAccessService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncGruposEmpresariaisRequest extends FormRequest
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
            'grupo_ids' => ['present', 'array'],
            'grupo_ids.*' => [
                'required',
                'uuid',
                'distinct',
                Rule::exists(config('database.default') . '.autorizacao.grupo_empresarial_grupo', 'uuid')
                    ->where(fn($query) => $query->whereNull('deleted_at')),
                new GrupoEmpresarialDisponivelParaUsuario(),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'grupo_ids.present' => 'É necessário informar o campo de grupos empresariais.',
            'grupo_ids.array' => 'Os grupos devem ser um array.',
            'grupo_ids.*.uuid' => 'Cada grupo deve ser um UUID válido.',
            'grupo_ids.*.distinct' => 'Não é permitido repetir grupo empresarial.',
            'grupo_ids.*.exists' => 'O grupo empresarial informado não existe.',
        ];
    }
}
