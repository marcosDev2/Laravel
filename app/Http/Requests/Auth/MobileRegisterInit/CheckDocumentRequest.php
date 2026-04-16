<?php

namespace App\Http\Requests\Auth\MobileRegisterInit;

use Illuminate\Foundation\Http\FormRequest;

class CheckDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'documento' => preg_replace('/\D/', '', (string) $this->input('documento', '')),
        ]);
    }

    public function rules(): array
    {
        return [
            'documento' => ['required', 'string', 'min:11', 'max:14'],
        ];
    }
}
