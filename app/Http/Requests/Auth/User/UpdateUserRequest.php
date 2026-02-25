<?php

namespace App\Http\Requests\Auth\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('cpf')) {
            $this->merge([
                'cpf' => preg_replace('/\D/', '', (string) $this->input('cpf')),
            ]);
        }
    }

    public function rules(): array
    {
        $id = $this->route('id');

        return [
            'cpf' => [
                'sometimes',
                'string',
                'cpf',
                Rule::unique(config('database.default') . '.auth.usuario', 'cpf')->ignore($id, 'uuid')->withoutTrashed(),
            ],
            'password' => [
                'sometimes',
                'string',
                'confirmed',
                Password::min(9)->mixedCase()->numbers()->symbols(),
            ],
            'email' => [
                'sometimes',
                'string',
                'email',
                'max:255',
                Rule::unique(config('database.default') . '.auth.usuario', 'email')->ignore($id, 'uuid')->withoutTrashed(),
            ],
            'nome' => ['sometimes', 'string', 'max:255'],
            'status' => ['sometimes', 'boolean'],
            'pessoa_uuid' => ['sometimes', 'nullable', 'uuid'],
        ];
    }

    public function messages(): array
    {
        return [
            'cpf.size' => 'O CPF deve ter 11 dígitos.',
            'cpf.regex' => 'O CPF deve conter apenas números.',
            'cpf.unique' => 'Já existe um usuário cadastrado com esse CPF.',
            'email.email' => 'O e-mail informado não é válido.',
            'email.unique' => 'Já existe um usuário cadastrado com esse e-mail.',
            'nome.max' => 'O nome deve ter no máximo 255 caracteres.',
            'password.confirmed' => 'A confirmação de senha não confere.',
            'status.boolean' => 'O campo status deve ser verdadeiro ou falso.',
        ];
    }
}
