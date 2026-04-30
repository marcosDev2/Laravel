<?php

namespace App\Http\Requests\Auth\MobileRegisterInit;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncMyPixKeysRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pix' => ['nullable', 'array'],
            'pix.*.uuid' => ['nullable', 'uuid'],
            'pix.*.tipo_chave' => ['required', Rule::in(['cpf', 'cnpj', 'email', 'telefone', 'aleatoria'])],
            'pix.*.chave' => ['required', 'string', 'max:255'],
            'pix.*.ativo' => ['sometimes', 'boolean'],
            'pix.*.observacao' => ['nullable', 'string', 'max:255'],
            'pix_deleted_uuids' => ['nullable', 'array'],
            'pix_deleted_uuids.*' => ['uuid'],
        ];
    }
}
