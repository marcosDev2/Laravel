<?php

namespace App\Http\Requests\Auth\MobileRegisterInit;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListUsersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => ['nullable', 'string'],
            'documento' => ['nullable', 'string'],
            'status' => ['nullable', Rule::in(['P', 'A', 'R', 'I'])],
            'tipo_pessoa' => ['nullable', Rule::in(['PF', 'PJ'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
