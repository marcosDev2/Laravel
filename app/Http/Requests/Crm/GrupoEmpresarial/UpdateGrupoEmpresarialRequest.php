<?php

namespace App\Http\Requests\Crm\GrupoEmpresarial;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGrupoEmpresarialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $uuid = $this->route('uuid');

        return [
            'grupo_empresarial' => ['required', 'uuid'],
            'nome' => [
                'required',
                'string',
                'max:100',
                Rule::unique('grupo_empresarial', 'nome')
                    ->withoutTrashed()
                    ->ignore($uuid, 'uuid'),
            ],
            'ativo' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'grupo_empresarial.required' => 'O identificador é obrigatório.',
            'grupo_empresarial.uuid' => 'O identificador deve ser um UUID válido.',
            'nome.required' => 'O nome é obrigatório.',
            'nome.max' => 'O nome deve ter no máximo 100 caracteres.',
            'nome.unique' => 'Já existe um registro com esse nome.',
            'ativo.required' => 'O campo ativo é obrigatório.',
            'ativo.boolean' => 'O campo ativo deve ser verdadeiro ou falso.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['nome' => trim($this->nome)]);
    }

    public function validationData(): array
    {
        return array_merge($this->all(), ['grupo_empresarial' => $this->route('uuid')]);
    }
}
