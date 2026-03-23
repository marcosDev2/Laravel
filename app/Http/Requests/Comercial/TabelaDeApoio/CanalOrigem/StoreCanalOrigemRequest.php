<?php

namespace App\Http\Requests\Comercial\TabelaDeApoio\CanalOrigem;

use Illuminate\Foundation\Http\FormRequest;

class StoreCanalOrigemRequest extends FormRequest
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
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O nome do canal de origem e obrigatorio.',
            'nome.string' => 'O nome do canal de origem deve ser um texto valido.',
            'nome.max' => 'O nome do canal de origem nao pode ter mais de 255 caracteres.',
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
