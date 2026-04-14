<?php

namespace App\Http\Requests\Auth\MobileRegisterInit;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDocumentRequirementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('chave')) {
            $this->merge([
                'chave' => trim((string) $this->input('chave', '')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'chave' => ['sometimes', 'string', 'max:100', 'alpha_dash', Rule::unique(config('database.default').'.auth.mobile_document_requirements', 'chave')->ignore($this->route('id'), 'uuid')],
            'nome' => ['sometimes', 'string', 'max:255'],
            'descricao' => ['nullable', 'string'],
            'tipo_pessoa' => ['sometimes', Rule::in(['PF', 'PJ', 'AMBOS'])],
            'obrigatorio' => ['sometimes', 'boolean'],
            'ativo' => ['sometimes', 'boolean'],
            'ordem' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
