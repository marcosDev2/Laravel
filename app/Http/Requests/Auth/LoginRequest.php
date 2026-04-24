<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'cpf' => preg_replace('/\D/', '', (string) $this->input('cpf', '')),
            'fcm_token' => trim((string) $this->input('fcm_token', '')),
            'client_type' => mb_strtolower(trim((string) $this->input('client_type', 'web'))),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'cpf' => ['required', 'string', 'cpf_cnpj'],
            'password' => ['required', 'string'],
            'fcm_token' => ['nullable', 'string', 'max:4096'],
            'client_type' => ['nullable', 'string', 'in:web,mobile'],
        ];
    }

    public function messages(): array
    {
        return [
            'cpf.required' => 'O CPF/CNPJ é obrigatório.',
            'cpf.cpf_cnpj' => 'O CPF/CNPJ informado deve ser válido.',
            'password.required' => 'A senha é obrigatória.',
            'client_type.in' => 'O tipo de cliente deve ser web ou mobile.',
        ];
    }
}
