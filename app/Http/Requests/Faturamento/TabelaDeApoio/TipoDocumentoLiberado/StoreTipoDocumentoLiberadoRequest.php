<?php

namespace App\Http\Requests\Faturamento\TabelaDeApoio\TipoDocumentoLiberado;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTipoDocumentoLiberadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tipo_documento_uuid' => [
                'required',
                'uuid',
                Rule::exists('tipo_documento', 'uuid'),
                Rule::unique('pgsql.faturamento.tipo_documento_liberado', 'tipo_documento_uuid'),
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'tipo_documento_uuid' => trim((string) $this->input('tipo_documento_uuid', '')),
        ]);
    }
}
