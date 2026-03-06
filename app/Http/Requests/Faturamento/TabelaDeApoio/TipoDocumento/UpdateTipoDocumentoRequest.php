<?php

namespace App\Http\Requests\Faturamento\TabelaDeApoio\TipoDocumento;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTipoDocumentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $uuid = (string) ($this->route('uuid')
            ?? $this->route('tipo_documento')
            ?? $this->route('tipos_documento'));

        return [
            'nome' => 'required|string|max:120',
            'sigla' => [
                'required',
                'string',
                'max:20',
                Rule::unique('tipo_documento', 'sigla')->ignore($uuid, 'uuid'),
            ],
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
