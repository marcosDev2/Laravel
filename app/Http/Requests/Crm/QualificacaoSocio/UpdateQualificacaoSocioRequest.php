<?php

namespace App\Http\Requests\Crm\QualificacaoSocio;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateQualificacaoSocioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $uuid = $this->route('uuid');
        return [
            'qualificacao_socio' => ['required', 'uuid'],
            'codigo' => [
                'required',
                'string',
                'max:10',
            ],
            'nome' => [
                'required',
                'string',
                'max:100',
                Rule::unique('qualificacao_socio', 'nome')->ignore($uuid, 'uuid'),
            ],
            'ativo' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'qualificacao_socio.required' => 'O identificador é obrigatório.',
            'qualificacao_socio.uuid' => 'O identificador deve ser um UUID válido.',
            'codigo.required' => 'O codigo e obrigatorio.',
            'codigo.max' => 'O codigo deve ter no maximo 10 caracteres.',
            'nome.required' => 'O nome é obrigatório.',
            'nome.max' => 'O nome deve ter no máximo 100 caracteres.',
            'nome.unique' => 'Já existe um registro com esse nome.',
            'ativo.required' => 'O campo ativo é obrigatório.',
            'ativo.boolean' => 'O campo ativo deve ser verdadeiro ou falso.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'codigo' => trim((string) $this->codigo),
            'nome' => trim((string) $this->nome),
        ]);
    }

    public function validationData(): array
    {
        return array_merge($this->all(), ['qualificacao_socio' => $this->route('uuid')]);
    }
}
