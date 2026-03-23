<?php

namespace App\Http\Requests\Comercial\Pipeline;

use Illuminate\Foundation\Http\FormRequest;

class AdvancePipelineFunilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'funil' => ['required', 'integer', 'between:1,8'],
        ];
    }

    public function messages(): array
    {
        return [
            'funil.required' => 'O funil de destino e obrigatorio.',
            'funil.integer' => 'O funil de destino deve ser um numero inteiro.',
            'funil.between' => 'O funil de destino deve estar entre 1 e 8.',
        ];
    }
}
