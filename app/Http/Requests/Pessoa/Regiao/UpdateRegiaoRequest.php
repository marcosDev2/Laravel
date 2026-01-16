<?php

namespace App\Http\Requests\Pessoa\Regiao;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRegiaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => [
                'sometimes',
                'string',
                'max:100',
                Rule::unique('regiao', 'nome')->ignore($this->route('uuid'), 'uuid'),
            ],
            'ativo' => [
                'sometimes',
                'boolean',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.max' => 'O nome da região não pode ter mais de 100 caracteres.',
            'nome.unique' => 'Já existe uma região com este nome.',
        ];
    }
}
