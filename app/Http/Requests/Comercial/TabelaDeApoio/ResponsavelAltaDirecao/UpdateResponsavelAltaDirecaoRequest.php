<?php

namespace App\Http\Requests\Comercial\TabelaDeApoio\ResponsavelAltaDirecao;

use Illuminate\Foundation\Http\FormRequest;

class UpdateResponsavelAltaDirecaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:255'],
            'ativo' => ['sometimes', 'boolean'],
            'telefone' => ['nullable', 'string', 'max:20'],
            'email' => ['required', 'string', 'email', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O nome do responsável da alta direção e obrigatório.',
            'nome.string' => 'O nome do responsável da alta direção deve ser um texto válido.',
            'nome.max' => 'O nome do responsável da alta direção não pode ter mais de 255 caracteres.',
            'ativo.boolean' => 'O campo ativo deve ser verdadeiro ou falso.',
            'telefone.string' => 'O telefone deve ser um texto válido.',
            'telefone.max' => 'O telefone não pode ter mais de 20 caracteres.',
            'email.required' => 'O e-mail do responsável da alta direção e obrigatório.',
            'email.string' => 'O e-mail deve ser um texto válido.',
            'email.email' => 'O e-mail informado não e válido.',
            'email.max' => 'O e-mail não pode ter mais de 255 caracteres.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nome' => trim((string) $this->input('nome', '')),
            'telefone' => $this->normalizeNullableString('telefone'),
            'email' => $this->normalizeEmail('email'),
        ]);
    }

    private function normalizeNullableString(string $key): ?string
    {
        if (!$this->has($key)) {
            return null;
        }

        $value = trim((string) $this->input($key, ''));

        return $value === '' ? null : $value;
    }

    private function normalizeEmail(string $key): string
    {
        return strtolower(trim((string) $this->input($key, '')));
    }
}
