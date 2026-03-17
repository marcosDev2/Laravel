<?php

namespace App\Http\Requests\Comercial\TabelaDeApoio\ProdutoServico;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProdutoServicoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:255'],
            'ativo' => ['sometimes', 'boolean'],
            'empresa_uuid' => ['required', 'uuid', Rule::exists('empresa', 'pessoa_uuid')],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O nome do produto/servico e obrigatorio.',
            'nome.string' => 'O nome do produto/servico deve ser um texto valido.',
            'nome.max' => 'O nome do produto/servico nao pode ter mais de 255 caracteres.',
            'ativo.boolean' => 'O campo ativo deve ser verdadeiro ou falso.',
            'empresa_uuid.required' => 'O UUID da empresa e obrigatorio.',
            'empresa_uuid.uuid' => 'O UUID da empresa deve ser um UUID valido.',
            'empresa_uuid.exists' => 'A empresa informada nao foi encontrada.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nome' => trim((string) $this->input('nome', '')),
        ]);
    }
}
