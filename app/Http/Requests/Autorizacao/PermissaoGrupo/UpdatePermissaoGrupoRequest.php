<?php

namespace App\Http\Requests\Autorizacao\PermissaoGrupo;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePermissaoGrupoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'grupo_nome' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique(config('database.default') . '.autorizacao.permissao_grupo', 'grupo_nome')
                    ->ignore($this->route('id'), 'uuid'),
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('grupo_nome')) {
            $this->merge(['grupo_nome' => mb_strtoupper($this->grupo_nome)]);
        }
    }
}
