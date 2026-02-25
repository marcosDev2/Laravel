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
            'grupo_nome' => ['required', 'string', 'max:255', 'unique:' . config('database.default') . '.autorizacao.permissao_grupo,grupo_nome'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('grupo_nome')) {
            $this->merge(['grupo_nome' => mb_strtoupper($this->grupo_nome)]);
        }
    }

    public function messages(): array
    {
        return [
            'grupo_nome.required' => 'O nome do grupo é obrigatório.',
        ];
    }
}
