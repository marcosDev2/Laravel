<?php

namespace App\Http\Requests\Auth\MobileRegisterInit;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['A', 'R', 'I'])],
            'observacao' => ['nullable', 'string'],
            'motivo_reprovacao' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $status = $this->input('status');

            if (in_array($status, ['R', 'I'], true) && trim((string) $this->input('observacao', '')) === '') {
                $validator->errors()->add('observacao', 'A observação é obrigatória para reprovação ou inativação.');
            }

            if ($status === 'R' && trim((string) $this->input('motivo_reprovacao', '')) === '') {
                $validator->errors()->add('motivo_reprovacao', 'O motivo de reprovação é obrigatório.');
            }
        });
    }
}
