<?php

namespace App\Http\Requests\Comercial\Pipeline;

use Illuminate\Foundation\Http\FormRequest;

class StorePipelineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pessoa_uuid' => ['required', 'uuid'],
            'nome_contato' => ['required', 'string', 'max:255'],
            'consultor_venda_uuid' => ['required', 'uuid'],
            'canal_origem_uuid' => ['required', 'uuid'],
        ];
    }

    public function messages(): array
    {
        return [
            'pessoa_uuid.required' => 'A pessoa e obrigatoria.',
            'pessoa_uuid.uuid' => 'A pessoa deve ser informada com um UUID valido.',
            'nome_contato.required' => 'O nome do contato e obrigatorio.',
            'nome_contato.string' => 'O nome do contato deve ser um texto valido.',
            'nome_contato.max' => 'O nome do contato nao pode ter mais de 255 caracteres.',
            'consultor_venda_uuid.required' => 'O consultor de venda e obrigatorio.',
            'consultor_venda_uuid.uuid' => 'O consultor de venda deve ser informado com um UUID valido.',
            'canal_origem_uuid.required' => 'O canal de origem e obrigatorio.',
            'canal_origem_uuid.uuid' => 'O canal de origem deve ser informado com um UUID valido.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nome_contato' => trim((string) $this->input('nome_contato', '')),
        ]);
    }
}
