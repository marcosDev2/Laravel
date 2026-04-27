<?php

namespace App\Http\Requests\Autorizacao\PermissaoGrupo;

use App\Rules\Autorizacao\NivelAcessoPermitidoParaUsuario;
use App\Services\Autorizacao\PermissaoGrupoAccessService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePermissaoGrupoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return app(PermissaoGrupoAccessService::class)->currentUserIsSuperAdmin();
    }

    public function rules(): array
    {
        return [
            'nome' => ['sometimes', 'string', 'max:255'],
            'grupo_nome' => [
                'required',
                'string',
                'max:255',
                Rule::unique(config('database.default') . '.autorizacao.permissao_grupo', 'grupo_nome')
                    ->withoutTrashed(),
            ],
            'nivel_acesso' => [
                'sometimes',
                'nullable',
                'integer',
                'min:1',
                'max:4',
                new NivelAcessoPermitidoParaUsuario(),
            ],
            'tipo_pessoa_permitido_uuid' => [
                'nullable',
                'uuid',
                Rule::exists(config('database.default') . '.autorizacao.grupo_empresarial_tipo_pessoa_permitido', 'uuid')
                    ->where(fn ($query) => $query->where('ativo', true)),
            ],
            'permissao_ids' => ['required', 'array', 'min:1'],
            'permissao_ids.*' => ['required', 'uuid', 'distinct', 'exists:'.config('database.default').'.autorizacao.permissao,uuid'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('nome') && ! $this->has('grupo_nome')) {
            $this->merge(['grupo_nome' => $this->input('nome')]);
        }

        if ($this->has('grupo_nome')) {
            $this->merge(['grupo_nome' => mb_strtoupper($this->grupo_nome)]);
        }

        if ($this->has('nivel_acesso') && blank($this->input('nivel_acesso'))) {
            $this->merge(['nivel_acesso' => null]);
        }

        if ($this->has('tipo_pessoa_permitido_uuid') && blank($this->input('tipo_pessoa_permitido_uuid'))) {
            $this->merge(['tipo_pessoa_permitido_uuid' => null]);
        }
    }

    public function messages(): array
    {
        return [
            'grupo_nome.required' => 'O nome do grupo é obrigatório.',
            'nivel_acesso.integer' => 'O nível de acesso deve ser um número inteiro.',
            'nivel_acesso.min' => 'O nível de acesso não pode ser menor que 1.',
            'nivel_acesso.max' => 'O nível de acesso não pode ser maior que 4.',
            'tipo_pessoa_permitido_uuid.uuid' => 'O tipo de pessoa permitido deve ser um UUID válido.',
            'tipo_pessoa_permitido_uuid.exists' => 'O tipo de pessoa permitido informado não existe ou não está ativo.',
            'permissao_ids.required' => 'É necessário informar ao menos uma permissão.',
            'permissao_ids.array' => 'As permissões devem ser enviadas em formato de lista.',
            'permissao_ids.min' => 'É necessário informar ao menos uma permissão.',
            'permissao_ids.*.uuid' => 'Cada permissão deve ser um UUID válido.',
            'permissao_ids.*.exists' => 'Uma ou mais permissões informadas não existem.',
            'permissao_ids.*.distinct' => 'A lista de permissões não pode conter valores duplicados.',
        ];
    }
}
