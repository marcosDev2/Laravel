<?php

namespace App\Http\Requests\Faturamento\TabelaDeApoio\TipoDocumento;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTipoDocumentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => 'required|string|max:120',
            'sigla' => ['required', 'string', 'max:20', Rule::unique('tipo_documento', 'sigla')],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nome' => trim((string) $this->input('nome', '')),
            'sigla' => strtoupper(trim((string) $this->input('sigla', ''))),
        ]);
    }
}
