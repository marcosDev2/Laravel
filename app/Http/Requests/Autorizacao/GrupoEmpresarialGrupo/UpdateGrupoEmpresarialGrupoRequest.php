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
            'tipo_pessoa_permitido_uuid' => [
                'sometimes',
                'uuid',
                Rule::exists(
                    config('database.default') . '.autorizacao.grupo_empresarial_tipo_pessoa_permitido',
                    'uuid'
                )->where(fn($query) => $query->where('ativo', true)),
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('nome')) {
            $this->merge(['nome' => mb_strtoupper($this->nome)]);
        }
    }

    public function messages(): array
    {
        return [
            'tipo_pessoa_permitido_uuid.uuid' => 'O tipo permitido deve ser um UUID válido.',
            'tipo_pessoa_permitido_uuid.exists' => 'O tipo permitido informado não existe ou está inativo.',
        ];
    }
}
