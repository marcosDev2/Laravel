<?php

namespace App\Http\Requests\Auth\MobileRegisterInit;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDocumentRequirementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'chave' => trim((string) $this->input('chave', '')),
        ]);
    }

    public function rules(): array
    {
        return [
            'chave' => ['required', 'string', 'max:100', 'alpha_dash', Rule::unique(config('database.default').'.auth.mobile_document_requirements', 'chave')],
            'nome' => ['required', 'string', 'max:255'],
            'descricao' => ['nullable', 'string'],
            'tipo_pessoa' => ['required', Rule::in(['PF', 'PJ', 'AMBOS'])],
            'obrigatorio' => ['nullable', 'boolean'],
            'ativo' => ['nullable', 'boolean'],
            'ordem' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
