<?php

namespace App\Http\Requests\Lancamento;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmarEstornoTokenRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'produto' => strtoupper(trim((string) $this->input('produto', ''))),
            'operacao_uuid' => trim((string) $this->input('operacao_uuid', '')),
            'token' => strtoupper(trim((string) $this->input('token', ''))),
            'motivo' => trim((string) $this->input('motivo', '')),
        ]);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'produto' => ['required', 'string', 'in:CIOT,DFD'],
            'operacao_uuid' => ['required', 'uuid'],
            'token' => ['required', 'string', 'size:6'],
            'motivo' => ['required', 'string', 'max:1000'],
        ];
    }
}
