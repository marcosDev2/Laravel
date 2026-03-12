<?php

namespace App\Http\Requests\Autorizacao\GrupoEmpresarialGrupo;

use App\Rules\Autorizacao\TipoPessoaPermitidoDisponivel;
use Illuminate\Foundation\Http\FormRequest;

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
                new TipoPessoaPermitidoDisponivel($this->input('grupo_uuid')),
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
            'grupo_uuid.uuid' => 'O grupo empresarial deve ser um UUID válido.',
            'grupo_uuid.exists' => 'O grupo empresarial informado não existe.',
        ];
    }
}
