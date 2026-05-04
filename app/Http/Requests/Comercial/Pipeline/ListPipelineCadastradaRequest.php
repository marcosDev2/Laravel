<?php

namespace App\Http\Requests\Comercial\Pipeline;

use Illuminate\Foundation\Http\FormRequest;

class ListPipelineCadastradaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}
