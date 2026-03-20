<?php

namespace App\Http\Requests\Comercial\Pipeline\DocumentoTipo;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePipelineDocumentoTipoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:255'],
            'somente_transportadora' => ['sometimes', 'boolean'],
            'ordem' => ['required', 'integer', 'min:1'],
            'ativo' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O nome do tipo de documento e obrigatorio.',
            'nome.string' => 'O nome do tipo de documento deve ser um texto valido.',
            'nome.max' => 'O nome do tipo de documento nao pode ter mais de 255 caracteres.',
            'somente_transportadora.boolean' => 'O campo somente_transportadora deve ser verdadeiro ou falso.',
            'ordem.required' => 'A ordem do tipo de documento e obrigatoria.',
            'ordem.integer' => 'A ordem do tipo de documento deve ser um numero inteiro.',
            'ordem.min' => 'A ordem do tipo de documento deve ser maior que zero.',
            'ativo.boolean' => 'O campo ativo deve ser verdadeiro ou falso.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nome' => trim((string) $this->input('nome', '')),
        ]);
    }
}
