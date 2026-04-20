<?php

namespace App\Http\Requests\Auth\MobileRegisterInit;

use Illuminate\Foundation\Http\FormRequest;

abstract class RegisterPessoaRequest extends FormRequest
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
            'senha' => (string) ($payload['senha'] ?? $this->input('senha', '')),
            'aceitou_termos' => $payload['aceitou_termos'] ?? $this->input('aceitou_termos'),
            'fcm_token' => trim((string) ($payload['fcm_token'] ?? $payload['push_token'] ?? $this->input('fcm_token', $this->input('push_token', '')))),
        ]);
    }

    public function rules(): array
    {
        return [
            'json' => ['required', 'string'],
            'cpf' => ['required', 'string', 'cpf'],
            'nome_completo' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'celular' => ['required', 'string', 'min:10', 'max:13'],
            'senha' => ['required', 'string', 'min:8'],
            'aceitou_termos' => ['required'],
            'fcm_token' => ['nullable', 'string', 'max:4096'],
        ];
    }
}
