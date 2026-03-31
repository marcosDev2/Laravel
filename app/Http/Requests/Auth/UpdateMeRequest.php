<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateMeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->user()?->uuid;

        $rules = [
            'email' => [
                'sometimes',
                'string',
                'email',
                'max:255',
                Rule::unique(config('database.default').'.auth.usuario', 'email')->ignore($id, 'uuid')->withoutTrashed(),
            ],
            'nome' => ['sometimes', 'string', 'max:255'],
            'password' => [
                'sometimes',
                'string',
                'confirmed',
                Password::min(9)->mixedCase()->numbers()->symbols(),
            ],
        ];

        if ($this->filled('password')) {
            $rules['current_password'] = [
                'required_with:password',
                'string',
                'current_password:api',
            ];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'email.email' => 'O e-mail informado não é válido.',
            'email.unique' => 'Já existe um usuário cadastrado com esse e-mail.',
            'nome.max' => 'O nome deve ter no máximo 255 caracteres.',
            'current_password.required_with' => 'A senha atual é obrigatória.',
            'current_password.current_password' => 'A senha atual não confere.',
            'password.confirmed' => 'A confirmação de senha não confere.',
            'password.min' => 'A senha deve ter no mínimo 9 caracteres.',
        ];
    }
}
