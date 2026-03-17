<?php

namespace App\Http\Requests\Comercial\TabelaDeApoio\ConsultorVenda;

use Illuminate\Foundation\Http\FormRequest;

class UpdateConsultorVendaRequest extends FormRequest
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
            'email' => ['nullable', 'string', 'email', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O nome do consultor de venda e obrigatorio.',
            'nome.string' => 'O nome do consultor de venda deve ser um texto valido.',
            'nome.max' => 'O nome do consultor de venda nao pode ter mais de 255 caracteres.',
            'ativo.boolean' => 'O campo ativo deve ser verdadeiro ou falso.',
            'telefone.string' => 'O telefone deve ser um texto valido.',
            'telefone.max' => 'O telefone nao pode ter mais de 20 caracteres.',
            'email.string' => 'O e-mail deve ser um texto valido.',
            'email.email' => 'O e-mail informado nao e valido.',
            'email.max' => 'O e-mail nao pode ter mais de 255 caracteres.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nome' => trim((string) $this->input('nome', '')),
            'telefone' => $this->normalizeNullableString('telefone'),
            'email' => $this->normalizeNullableEmail('email'),
        ]);
    }

    private function normalizeNullableString(string $key): ?string
    {
        if (! $this->has($key)) {
            return null;
        }

        $value = trim((string) $this->input($key, ''));

        return $value === '' ? null : $value;
    }

    private function normalizeNullableEmail(string $key): ?string
    {
        if (! $this->has($key)) {
            return null;
        }

        $value = strtolower(trim((string) $this->input($key, '')));

        return $value === '' ? null : $value;
    }
}
