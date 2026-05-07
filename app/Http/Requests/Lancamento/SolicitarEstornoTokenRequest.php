<?php

namespace App\Http\Requests\Lancamento;

use Illuminate\Foundation\Http\FormRequest;

class SolicitarEstornoTokenRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'produto' => strtoupper(trim((string) $this->input('produto', ''))),
            'operacao_uuid' => trim((string) $this->input('operacao_uuid', '')),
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
        ];
    }
}
