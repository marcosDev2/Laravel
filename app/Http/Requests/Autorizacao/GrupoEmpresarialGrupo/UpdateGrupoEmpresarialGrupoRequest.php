<?php

namespace App\Http\Requests\Autorizacao\GrupoEmpresarialGrupo;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGrupoEmpresarialGrupoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique(config('database.default') . '.autorizacao.grupo_empresarial_grupo', 'nome')
                    ->ignore($this->route('id'), 'uuid'),
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('nome')) {
            $this->merge(['nome' => mb_strtoupper($this->nome)]);
        }
    }
}
