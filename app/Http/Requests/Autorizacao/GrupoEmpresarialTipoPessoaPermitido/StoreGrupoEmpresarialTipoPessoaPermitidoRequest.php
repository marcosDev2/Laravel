<?php

namespace App\Http\Requests\Autorizacao\GrupoEmpresarialTipoPessoaPermitido;

use App\Rules\Autorizacao\ColunaBooleanaPessoaExiste;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGrupoEmpresarialTipoPessoaPermitidoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tipo' => [
                'required',
                'string',
                'max:50',
                Rule::unique(config('database.default') . '.autorizacao.grupo_empresarial_tipo_pessoa_permitido', 'tipo'),
            ],
            'descricao' => ['nullable', 'string', 'max:255'],
            'coluna_validacao' => [
                'required',
                'string',
                'max:100',
                new ColunaBooleanaPessoaExiste(),
                Rule::unique(config('database.default') . '.autorizacao.grupo_empresarial_tipo_pessoa_permitido', 'coluna_validacao'),
            ],
            'ativo' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'tipo.required' => 'O tipo e obrigatorio.',
            'tipo.unique' => 'Ja existe um tipo com este nome.',
            'coluna_validacao.required' => 'A coluna de validacao e obrigatoria.',
            'coluna_validacao.unique' => 'Ja existe um tipo usando esta coluna de validacao.',
            'ativo.boolean' => 'O campo ativo deve ser verdadeiro ou falso.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $payload = [];

        if ($this->has('tipo')) {
            $payload['tipo'] = mb_strtolower(trim((string) $this->input('tipo')));
        }

        if ($this->has('coluna_validacao')) {
            $payload['coluna_validacao'] = mb_strtolower(trim((string) $this->input('coluna_validacao')));
        }

        if ($this->has('descricao') && $this->input('descricao') !== null) {
            $payload['descricao'] = trim((string) $this->input('descricao'));
        }

        if (!empty($payload)) {
            $this->merge($payload);
        }
    }
}
