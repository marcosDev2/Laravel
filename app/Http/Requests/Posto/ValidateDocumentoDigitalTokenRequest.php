<?php

namespace App\Http\Requests\Posto;

use Illuminate\Foundation\Http\FormRequest;

class ValidateDocumentoDigitalTokenRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'documento_uuid' => (string) $this->input('documento_uuid', ''),
            'token' => preg_replace('/\D/', '', trim((string) $this->input('token', ''))),
        ]);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'documento_uuid' => ['required', 'uuid'],
            'token' => ['required', 'digits:6'],
        ];
    }
}
