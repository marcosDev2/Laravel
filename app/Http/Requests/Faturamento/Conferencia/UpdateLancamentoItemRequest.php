<?php

namespace App\Http\Requests\Faturamento\Conferencia;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLancamentoItemRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('peso_chegada')) {
            $pesoChegada = $this->input('peso_chegada');

            if (is_string($pesoChegada) && trim($pesoChegada) === '') {
                $this->merge(['peso_chegada' => null]);
            }
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'transportadora_uuid' => ['sometimes', 'nullable', 'uuid', Rule::exists('transportadora', 'pessoa_uuid')],
            'numero_doc' => ['sometimes', 'string', 'max:120'],
            'peso_chegada' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'valor' => ['sometimes', 'numeric', 'min:0'],
            'tipo_documento_uuid' => ['prohibited'],
            'produto_uuid' => ['prohibited'],
        ];
    }
}
