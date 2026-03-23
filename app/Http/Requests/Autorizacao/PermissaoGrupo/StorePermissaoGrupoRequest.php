<?php

namespace App\Http\Requests\Autorizacao\PermissaoGrupo;

use Illuminate\Foundation\Http\FormRequest;

class StorePermissaoGrupoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => ['sometimes', 'string', 'max:255'],
            'grupo_nome' => ['required', 'string', 'max:255', 'unique:'.config('database.default').'.autorizacao.permissao_grupo,grupo_nome'],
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
    }

    public function messages(): array
    {
        return [
            'grupo_nome.required' => 'O nome do grupo é obrigatório.',
            'permissao_ids.required' => 'É necessário informar ao menos uma permissão.',
            'permissao_ids.array' => 'As permissões devem ser enviadas em formato de lista.',
            'permissao_ids.min' => 'É necessário informar ao menos uma permissão.',
            'permissao_ids.*.uuid' => 'Cada permissão deve ser um UUID válido.',
            'permissao_ids.*.exists' => 'Uma ou mais permissões informadas não existem.',
            'permissao_ids.*.distinct' => 'A lista de permissões não pode conter valores duplicados.',
        ];
    }
}
