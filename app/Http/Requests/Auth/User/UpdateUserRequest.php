<?php

namespace App\Http\Requests\Auth\User;

use App\Rules\Autorizacao\GrupoEmpresarialDisponivelParaUsuario;
use App\Rules\Autorizacao\GrupoPermissaoDisponivelParaContexto;
use App\Services\Autorizacao\PermissaoGrupoAccessService;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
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

    protected function prepareForValidation(): void
    {
        if ($this->has('cpf')) {
            $this->merge([
                'cpf' => preg_replace('/\D/', '', (string) $this->input('cpf')),
            ]);
        }
    }

    public function rules(): array
    {
        $id = $this->route('id');

        return [
            'cpf' => [
                'sometimes',
                'string',
                'cpf',
                Rule::unique(config('database.default') . '.auth.usuario', 'cpf')->ignore($id, 'uuid')->withoutTrashed(),
            ],
            'email' => [
                'sometimes',
                'string',
                'email',
                'max:255',
                Rule::unique(config('database.default') . '.auth.usuario', 'email')->ignore($id, 'uuid')->withoutTrashed(),
            ],
            'nome' => ['sometimes', 'string', 'max:255'],
            'ativo' => ['sometimes', 'boolean'],
            'pessoa_uuid' => ['sometimes', 'nullable', 'uuid'],
            'usuario_empresarial_grupo' => ['sometimes', 'array'],
            'usuario_empresarial_grupo.*' => [
                'required',
                'uuid',
                'distinct',
                Rule::exists(config('database.default') . '.autorizacao.grupo_empresarial_grupo', 'uuid')
                    ->where(fn($query) => $query->whereNull('deleted_at')),
                new GrupoEmpresarialDisponivelParaUsuario(),
            ],
            'usuario_permissao_grupo' => ['sometimes', 'array'],
            'usuario_permissao_grupo.*' => [
                'required',
                'uuid',
                'distinct',
                Rule::exists(config('database.default') . '.autorizacao.permissao_grupo', 'uuid')
                    ->where(fn($query) => $query->whereNull('deleted_at')),
                new GrupoPermissaoDisponivelParaContexto(),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'cpf.size' => 'O CPF deve ter 11 dígitos.',
            'cpf.regex' => 'O CPF deve conter apenas números.',
            'cpf.unique' => 'Já existe um usuário cadastrado com esse CPF.',
            'email.email' => 'O e-mail informado não é válido.',
            'email.unique' => 'Já existe um usuário cadastrado com esse e-mail.',
            'nome.max' => 'O nome deve ter no máximo 255 caracteres.',
            'ativo.boolean' => 'O campo ativo deve ser verdadeiro ou falso.',
            'usuario_empresarial_grupo.array' => 'Os grupos empresariais devem ser um array.',
            'usuario_empresarial_grupo.*.uuid' => 'Cada grupo empresarial deve ser um UUID válido.',
            'usuario_empresarial_grupo.*.distinct' => 'Não é permitido repetir grupo empresarial.',
            'usuario_empresarial_grupo.*.exists' => 'O grupo empresarial informado não existe.',
            'usuario_permissao_grupo.array' => 'Os grupos de permissão devem ser um array.',
            'usuario_permissao_grupo.*.uuid' => 'Cada grupo de permissão deve ser um UUID válido.',
            'usuario_permissao_grupo.*.distinct' => 'Não é permitido repetir grupo de permissão.',
            'usuario_permissao_grupo.*.exists' => 'O grupo de permissão informado não existe.',
        ];
    }
}
