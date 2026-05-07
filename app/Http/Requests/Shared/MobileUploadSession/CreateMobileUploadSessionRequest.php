<?php

namespace App\Http\Requests\Shared\MobileUploadSession;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateMobileUploadSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'accept' => ['required', 'string'],
            'multiple' => ['required', 'boolean'],
            'maxFileSizeMb' => ['required', 'integer', 'min:1', 'max:50'],
            'expiresInMinutes' => ['required', 'integer', 'min:1', 'max:60'],
            'context' => ['nullable', 'array'],
            'context.origin' => [
                Rule::requiredIf(
                    fn (): bool => array_key_exists('context', $this->all())
                        && $this->input('context') !== null
                ),
                'string',
            ],
            'context.document' => ['nullable', 'array'],
        ];
    }
}
