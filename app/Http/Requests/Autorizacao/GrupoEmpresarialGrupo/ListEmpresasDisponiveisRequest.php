<?php

namespace App\Http\Requests\Autorizacao\GrupoEmpresarialGrupo;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListEmpresasDisponiveisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'tipo_pessoa_permitido_uuid' => $this->route('tipoUuid'),
        ]);
    }

    public function rules(): array
    {
        return [
            'tipo_pessoa_permitido_uuid' => [
                'required',
                'uuid',
                Rule::exists(
                    config('database.default') . '.autorizacao.grupo_empresarial_tipo_pessoa_permitido',
                    'uuid'
                )->where(fn($query) => $query->where('ativo', true)),
            ],
            'grupo_uuid' => [
                'sometimes',
                'uuid',
                'exists:' . config('database.default') . '.autorizacao.grupo_empresarial_grupo,uuid',
            ],
            'q' => ['sometimes', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'tipo_pessoa_permitido_uuid.required' => 'O tipo permitido é obrigatório.',
            'tipo_pessoa_permitido_uuid.uuid' => 'O tipo permitido deve ser um UUID válido.',
            'tipo_pessoa_permitido_uuid.exists' => 'O tipo permitido informado não existe ou está inativo.',
            'grupo_uuid.uuid' => 'O grupo empresarial deve ser um UUID válido.',
            'grupo_uuid.exists' => 'O grupo empresarial informado não existe.',
        ];
    }
}
