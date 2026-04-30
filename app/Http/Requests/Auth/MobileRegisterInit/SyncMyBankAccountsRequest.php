<?php

namespace App\Http\Requests\Auth\MobileRegisterInit;

use Illuminate\Foundation\Http\FormRequest;

class SyncMyBankAccountsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'dados_bancarios' => ['nullable', 'array'],
            'dados_bancarios.*.uuid' => ['nullable', 'uuid'],
            'dados_bancarios.*.banco_uuid' => ['required', 'exists:banco,uuid'],
            'dados_bancarios.*.agencia' => ['required', 'string', 'max:20'],
            'dados_bancarios.*.conta' => ['required', 'string', 'max:30'],
            'dados_bancarios.*.tipo_conta' => ['required', 'string', 'max:20'],
            'dados_bancarios.*.ativo' => ['sometimes', 'boolean'],
            'dados_bancarios_deleted_uuids' => ['nullable', 'array'],
            'dados_bancarios_deleted_uuids.*' => ['uuid'],
        ];
    }
}
