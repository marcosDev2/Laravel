<?php

namespace App\Http\Requests\Auth\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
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
            'cpf' => [
                'required',
                'string',
                'cpf',
                Rule::unique(config('database.default') . '.auth.usuario', 'cpf')->withoutTrashed(),
            ],
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(9)->mixedCase()->numbers()->symbols(),
            ],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(config('database.default') . '.auth.usuario', 'email')->withoutTrashed(),
            ],
            'nome' => ['required', 'string', 'max:255'],
            'status' => ['nullable', 'boolean'],
            'pessoa_uuid' => ['nullable', 'uuid'],
        ];
    }

    public function messages(): array
    {
        return [
            'cpf.required' => 'O CPF é obrigatório.',
            'cpf.unique' => 'Já existe um usuário cadastrado com esse CPF.',
            'password.required' => 'A senha é obrigatória.',
            'password.confirmed' => 'A confirmação de senha não confere.',
            'email.required' => 'O e-mail é obrigatório.',
            'email.email' => 'O e-mail informado não é válido.',
            'email.unique' => 'Já existe um usuário cadastrado com esse e-mail.',
            'nome.required' => 'O nome é obrigatório.',
            'nome.max' => 'O nome deve ter no máximo 255 caracteres.',
        ];
    }
}
