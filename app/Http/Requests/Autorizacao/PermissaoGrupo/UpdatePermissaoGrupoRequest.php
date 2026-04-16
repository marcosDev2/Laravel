<?php

namespace App\Http\Requests\Autorizacao\PermissaoGrupo;

use App\Rules\Autorizacao\NivelAcessoPermitidoParaUsuario;
use App\Services\Autorizacao\PermissaoGrupoAccessService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePermissaoGrupoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return app(PermissaoGrupoAccessService::class)->currentUserIsSuperAdmin();
    }

    public function rules(): array
    {
        return [
            'grupo_nome' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique(config('database.default') . '.autorizacao.permissao_grupo', 'grupo_nome')
                    ->withoutTrashed()
                    ->ignore($this->route('id'), 'uuid'),
            ],
            'tipo_pessoa_permitido_uuid' => [
                'sometimes',
                'nullable',
                'uuid',
                Rule::exists(config('database.default') . '.autorizacao.grupo_empresarial_tipo_pessoa_permitido', 'uuid')
                    ->where(fn ($query) => $query->where('ativo', true)),
            ],
            'nivel_acesso' => [
                'sometimes',
                'nullable',
                'integer',
                'min:1',
                'max:4',
                new NivelAcessoPermitidoParaUsuario(),
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('grupo_nome')) {
            $this->merge(['grupo_nome' => mb_strtoupper($this->grupo_nome)]);
        }

        if ($this->has('tipo_pessoa_permitido_uuid') && blank($this->input('tipo_pessoa_permitido_uuid'))) {
            $this->merge(['tipo_pessoa_permitido_uuid' => null]);
        }

        if ($this->has('nivel_acesso') && blank($this->input('nivel_acesso'))) {
            $this->merge(['nivel_acesso' => null]);
        }
    }

    public function messages(): array
    {
        return [
            'grupo_nome.unique' => 'O nome do grupo de permissão já está em uso.',
            'nivel_acesso.integer' => 'O nível de acesso deve ser um número inteiro.',
            'nivel_acesso.min' => 'O nível de acesso não pode ser menor que 1.',
            'nivel_acesso.max' => 'O nível de acesso não pode ser maior que 4.',
            'tipo_pessoa_permitido_uuid.uuid' => 'O tipo de pessoa permitido deve ser um UUID válido.',
            'tipo_pessoa_permitido_uuid.exists' => 'O tipo de pessoa permitido informado não existe ou não está ativo.',
        ];
    }
}
