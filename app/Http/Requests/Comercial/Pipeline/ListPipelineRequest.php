<?php

namespace App\Http\Requests\Comercial\Pipeline;

use Illuminate\Foundation\Http\FormRequest;

class ListPipelineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'funil' => ['sometimes', 'integer', 'between:1,8'],
            'ativo' => ['sometimes'],
            'pessoa_uuid' => ['sometimes', 'uuid'],
            'consultor_venda_uuid' => ['sometimes', 'uuid'],
            'canal_origem_uuid' => ['sometimes', 'uuid'],
            'nome_contato' => ['sometimes', 'string', 'max:255'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (!$this->has('ativo')) {
            $this->merge([
                'ativo' => true,
            ]);
        }

        if ($this->has('nome_contato')) {
            $this->merge([
                'nome_contato' => trim((string) $this->input('nome_contato')),
            ]);
        }
    }
}
