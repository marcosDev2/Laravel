<?php

namespace App\Http\Requests\Auth\MobileRegisterInit;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UploadUserDocumentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $meta = $this->input('extras_meta');

        if (is_string($meta)) {
            $decoded = json_decode($meta, true);

            $this->merge([
                'extras_meta' => is_array($decoded) ? $decoded : $meta,
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'extras' => ['sometimes', 'array'],
            'extras.*' => ['file'],
            'extras_meta' => ['sometimes', 'array'],
            'extras_meta.*.nome' => ['required_with:extras', 'string', 'max:255'],
            'extras_meta.*.chave' => ['nullable', 'string', 'max:100', 'alpha_dash'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function (Validator $validator): void {
            $extras = $this->file('extras', []);
            $meta = $this->input('extras_meta', []);

            if (! is_array($extras) || $extras === []) {
                return;
            }

            if (! is_array($meta) || count($meta) !== count($extras)) {
                $validator->errors()->add('extras_meta', 'Informe um item de extras_meta para cada arquivo enviado em extras[].');
            }
        });
    }
}
