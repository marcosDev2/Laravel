<?php

namespace App\Http\Requests\Auth\MobileRegisterInit;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WhatsAppDiagnosticRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'template' => trim((string) $this->input('template', '')),
            'celular' => preg_replace('/\D/', '', (string) $this->input('celular', '')),
            'token' => trim((string) $this->input('token', '')),
        ]);
    }

    public function rules(): array
    {
        return [
            'template' => ['required', Rule::in([
                'sendRegisterTokenMotorista',
                'sendMessageApproveUserMotorista',
                'sendMessageReproveUserMotorista',
            ])],
            'celular' => ['required', 'string', 'min:10', 'max:13'],
            'token' => ['nullable', 'digits:6'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            if ($this->input('template') === 'sendRegisterTokenMotorista' && trim((string) $this->input('token')) === '') {
                $validator->errors()->add('token', 'O token é obrigatório para o template de cadastro.');
            }
        });
    }
}
