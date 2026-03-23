<?php

namespace App\Http\Requests\Comercial\Pipeline;

use Illuminate\Foundation\Http\FormRequest;

class ListPipelinePessoaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => ['sometimes', 'string', 'max:255'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('nome')) {
            $this->merge([
                'nome' => trim((string) $this->input('nome')),
            ]);
        }
    }
}
