<?php

namespace App\Http\Requests\Faturamento\TabelaDeApoio\TipoDocumentoLiberado;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTipoDocumentoLiberadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $uuid = (string) ($this->route('uuid')
            ?? $this->route('tipo_documento_liberado')
            ?? $this->route('tipos_documento_liberado'));

        return [
            'tipo_documento_uuid' => [
                'required',
                'uuid',
                Rule::exists('tipo_documento', 'uuid'),
                Rule::unique('pgsql.faturamento.tipo_documento_liberado', 'tipo_documento_uuid')->ignore($uuid, 'uuid'),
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
