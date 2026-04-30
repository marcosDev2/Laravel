<?php

namespace App\Http\Requests\Auth\User;

use App\Rules\Autorizacao\GrupoEmpresarialDisponivelParaUsuario;
use App\Rules\Autorizacao\GrupoPermissaoDisponivelParaContexto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'cpf' => preg_replace('/\D/', '', (string) $this->input('cpf', '')),
        ]);
    }

    public function rules(): array
    {
        return [
            'cpf' => [
                'required',
                'string',
                'cpf_cnpj',
                Rule::unique(config('database.default').'.auth.usuario', 'cpf')->withoutTrashed(),
            ],
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(9)->mixedCase()->numbers()->symbols(),
            ],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(config('database.default').'.auth.usuario', 'email')->withoutTrashed(),
            ],
            'nome' => ['required', 'string', 'max:255'],
            'ativo' => ['nullable', 'boolean'],
            'pessoa_uuid' => ['nullable', 'uuid'],
            'usuario_empresarial_grupo' => ['sometimes', 'array'],
            'usuario_empresarial_grupo.*' => [
                'required',
                'uuid',
                'distinct',
                Rule::exists(config('database.default').'.autorizacao.grupo_empresarial_grupo', 'uuid')
                    ->where(fn ($query) => $query->whereNull('deleted_at')),
                new GrupoEmpresarialDisponivelParaUsuario(),
            ],
            'usuario_permissao_grupo' => ['sometimes', 'array'],
            'usuario_permissao_grupo.*' => [
                'required',
                'uuid',
                'distinct',
                Rule::exists(config('database.default').'.autorizacao.permissao_grupo', 'uuid')
                    ->where(fn ($query) => $query->whereNull('deleted_at')),
                new GrupoPermissaoDisponivelParaContexto(),
            ],
            'usuario_permissao_negada' => ['sometimes', 'array'],
            'usuario_permissao_negada.*' => [
                'required',
                'uuid',
                'distinct',
                'exists:'.config('database.default').'.autorizacao.permissao,uuid',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'cpf.required' => 'O CPF/CNPJ é obrigatório.',
            'cpf.cpf_cnpj' => 'O CPF/CNPJ informado deve ser válido.',
            'cpf.unique' => 'Já existe um usuário cadastrado com esse CPF/CNPJ.',
            'password.required' => 'A senha é obrigatória.',
            'password.confirmed' => 'A confirmação de senha não confere.',
            'email.required' => 'O e-mail é obrigatório.',
            'email.email' => 'O e-mail informado não é válido.',
            'email.unique' => 'Já existe um usuário cadastrado com esse e-mail.',
            'nome.required' => 'O nome é obrigatório.',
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
            'usuario_permissao_negada.array' => 'As permissões negadas devem ser um array.',
            'usuario_permissao_negada.*.uuid' => 'Cada permissão negada deve ser um UUID válido.',
            'usuario_permissao_negada.*.distinct' => 'Não é permitido repetir permissão negada.',
            'usuario_permissao_negada.*.exists' => 'A permissão negada informada não existe.',
        ];
    }
}
