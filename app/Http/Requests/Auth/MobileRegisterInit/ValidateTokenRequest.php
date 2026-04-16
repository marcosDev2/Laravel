<?php

namespace App\Http\Requests\Auth\MobileRegisterInit;

use Illuminate\Foundation\Http\FormRequest;

class ValidateTokenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'cpf' => preg_replace('/\D/', '', (string) $this->input('cpf', '')),
            'token' => preg_replace('/\D/', '', trim((string) $this->input('token', ''))),
        ]);
    }

    public function rules(): array
    {
        return [
            'cpf' => ['required', 'string', 'cpf'],
            'token' => ['required', 'digits:6'],
        ];
    }
}
