<?php

namespace App\Http\Requests\Protocolo\Lote;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'codigo' => ['required', 'string', 'max:80'],
        ];
    }

    public function messages(): array
    {
        return [
            'codigo.required' => 'O codigo do lote e obrigatorio.',
            'codigo.string' => 'O codigo do lote deve ser um texto valido.',
            'codigo.max' => 'O codigo do lote nao pode ter mais de 80 caracteres.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'codigo' => trim((string) $this->input('codigo', '')),
        ]);
    }
}
