<?php

namespace App\Http\Requests\Auth\MobileRegisterInit;

use Illuminate\Foundation\Http\FormRequest;

class SendTokenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'cpf' => preg_replace('/\D/', '', (string) $this->input('cpf', '')),
            'celular' => preg_replace('/\D/', '', (string) $this->input('celular', '')),
            'email' => mb_strtolower(trim((string) $this->input('email', ''))),
        ]);
    }

    public function rules(): array
    {
        return [
            'cpf' => ['required', 'string', 'cpf'],
            'celular' => ['required', 'string', 'min:10', 'max:13'],
            'email' => ['required', 'string', 'email', 'max:255'],
        ];
    }
}
