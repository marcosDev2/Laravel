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
            'inline' => ['sometimes', 'array'],
            'inline.*' => ['file'],
            'anexos' => ['sometimes', 'array'],
            'anexos.*' => ['file'],
            'arquivos' => ['sometimes', 'array'],
            'arquivos.*' => ['file'],
        ];
    }

    public function messages(): array
    {
        return [
            'nota.required' => 'A nota da anotacao e obrigatoria.',
            'nota.string' => 'A nota da anotacao deve ser um texto valido.',
            'inline.array' => 'Os arquivos inline devem ser informados em uma lista.',
            'inline.*.file' => 'Cada arquivo inline da anotacao deve ser um arquivo valido.',
            'anexos.array' => 'Os anexos da anotacao devem ser informados em uma lista.',
            'anexos.*.file' => 'Cada anexo da anotacao deve ser um arquivo valido.',
            'arquivos.array' => 'Os arquivos devem ser informados em uma lista.',
            'arquivos.*.file' => 'Cada arquivo da anotacao deve ser um arquivo valido.',
        ];
    }
}
