<?php

namespace App\Http\Requests\Comercial\TabelaDeApoio\ProdutoServico;

use Illuminate\Foundation\Http\FormRequest;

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
            'codigo' => ['sometimes', 'nullable', 'string', 'max:80'],
            'ativo' => ['sometimes', 'boolean'],
            'categoria_produto_servicos_uuid' => ['required', 'uuid'],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O nome do produto/servico e obrigatorio.',
            'nome.string' => 'O nome do produto/servico deve ser um texto valido.',
            'nome.max' => 'O nome do produto/servico nao pode ter mais de 255 caracteres.',
            'codigo.string' => 'O codigo do produto/servico deve ser um texto valido.',
            'codigo.max' => 'O codigo do produto/servico nao pode ter mais de 80 caracteres.',
            'ativo.boolean' => 'O campo ativo deve ser verdadeiro ou falso.',
            'categoria_produto_servicos_uuid.required' => 'O UUID da categoria do produto/servico e obrigatorio.',
            'categoria_produto_servicos_uuid.uuid' => 'O UUID da categoria do produto/servico deve ser um UUID valido.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $payload = [
            'nome' => trim((string) $this->input('nome', '')),
        ];

        if ($this->has('codigo')) {
            $codigo = strtoupper(trim((string) $this->input('codigo', '')));
            $payload['codigo'] = $codigo !== '' ? $codigo : null;
        }

        $this->merge($payload);
    }
}
