<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'cpf' => preg_replace('/\D/', '', (string) $this->input('cpf', '')),
        ]);
    }

    public function rules(): array
    {
        return [
            'cpf' => ['required', 'string', 'size:11', 'regex:/^\d{11}$/', Rule::unique('usuario', 'cpf')],
            'password' => [
                'required',
                'string',
                Password::min(9)->mixedCase()->numbers()->symbols(),
            ],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('usuario', 'email')],
            'nome' => ['required', 'string', 'max:255'],
            'status' => ['nullable', 'boolean'],
            'pessoa_id' => ['nullable', 'uuid'],
        ];
    }
}
