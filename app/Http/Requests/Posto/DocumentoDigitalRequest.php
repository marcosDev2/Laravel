<?php

namespace App\Http\Requests\Posto;

use Illuminate\Foundation\Http\FormRequest;

class DocumentoDigitalRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->has('produto')) {
            return;
        }

        $produto = $this->input('produto');

        if (is_string($produto)) {
            $produto = array_values(array_filter(array_map(
                static fn (string $value) => strtoupper(trim($value)),
                explode(',', $produto)
            )));
        } elseif (is_array($produto)) {
            $produto = array_values(array_filter(array_map(
                static fn ($value) => is_string($value) ? strtoupper(trim($value)) : $value,
                $produto
            )));
        }

        $this->merge(['produto' => $produto]);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'codigo' => ['sometimes', 'string', 'max:120'],
            'cpf_cnpj_motorista' => ['sometimes', 'string', 'max:20'],
            'cpf_cnpj_transportadora' => ['sometimes', 'string', 'max:20'],
            'numero_documento' => ['sometimes', 'string', 'max:120'],
            'placa' => ['sometimes', 'string', 'max:20'],
            'produto' => ['sometimes', 'array', 'min:1'],
            'produto.*' => ['string', 'max:80'],
            'search' => ['sometimes', 'string', 'max:120'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}
