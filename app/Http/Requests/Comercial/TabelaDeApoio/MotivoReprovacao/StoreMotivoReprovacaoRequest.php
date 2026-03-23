<?php

namespace App\Http\Requests\Comercial\TabelaDeApoio\MotivoReprovacao;

use Illuminate\Foundation\Http\FormRequest;

class StoreMotivoReprovacaoRequest extends FormRequest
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
            'nome.required' => 'O nome do motivo de reprovacao e obrigatorio.',
            'nome.string' => 'O nome do motivo de reprovacao deve ser um texto valido.',
            'nome.max' => 'O nome do motivo de reprovacao nao pode ter mais de 255 caracteres.',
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
