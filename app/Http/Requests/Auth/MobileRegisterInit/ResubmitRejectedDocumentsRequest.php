<?php

namespace App\Http\Requests\Auth\MobileRegisterInit;

use Illuminate\Foundation\Http\FormRequest;

class ResubmitRejectedDocumentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $json = json_decode((string) $this->input('json', '{}'), true);
        $payload = is_array($json) ? $json : [];

        $this->merge([
            ...$payload,
            'cpf' => preg_replace('/\D/', '', (string) ($payload['cpf'] ?? $this->input('cpf', ''))),
            'celular' => preg_replace('/\D/', '', (string) ($payload['celular'] ?? $this->input('celular', ''))),
            'email' => mb_strtolower(trim((string) ($payload['email'] ?? $this->input('email', '')))),
            'nome_completo' => trim((string) ($payload['nome_completo'] ?? $this->input('nome_completo', ''))),
            'fcm_token' => trim((string) ($payload['fcm_token'] ?? $payload['push_token'] ?? $this->input('fcm_token', $this->input('push_token', '')))),
        ]);
    }

    public function rules(): array
    {
        return [
            'json' => ['nullable', 'string'],
            'cpf' => ['nullable', 'string', 'cpf_cnpj'],
            'nome_completo' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'celular' => ['nullable', 'string', 'min:10', 'max:13'],
            'fcm_token' => ['nullable', 'string', 'max:4096'],
        ];
    }
}
