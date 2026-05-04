<?php

namespace App\Http\Requests\Lancamento\Ciot;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CancelCiotRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $payload = $this->all();
        $motivo = preg_replace('/\s+/', ' ', trim((string) data_get($payload, 'motivo', '')));

        data_set($payload, 'motivo', $motivo);

        $this->replace($payload);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'motivo' => ['required', 'string', 'min:2', 'max:255'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function (Validator $validator): void {
            $motivo = mb_strtolower((string) $this->input('motivo', ''));

            if (in_array($motivo, ['', '-', '.', 'n/a', 'na', 'null'], true)) {
                $validator->errors()->add('motivo', 'O motivo informado e invalido.');
            }
        });
    }
}
