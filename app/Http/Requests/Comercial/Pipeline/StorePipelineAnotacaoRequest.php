<?php

namespace App\Http\Requests\Comercial\Pipeline;

use Illuminate\Foundation\Http\FormRequest;

class StorePipelineAnotacaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nota' => ['required', 'string'],
            'arquivos' => ['sometimes', 'array'],
            'arquivos.*' => ['file'],
        ];
    }

    public function messages(): array
    {
        return [
            'nota.required' => 'A nota da anotacao e obrigatoria.',
            'nota.string' => 'A nota da anotacao deve ser um texto valido.',
            'arquivos.array' => 'Os arquivos devem ser informados em uma lista.',
            'arquivos.*.file' => 'Cada arquivo da anotacao deve ser um arquivo valido.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nota' => trim((string) $this->input('nota', '')),
        ]);
    }
}
