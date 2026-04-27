<?php

namespace App\Http\Requests\Protocolo\Protocolo;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProtocoloRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $connection = config('database.default');

        return [
            'lote_uuid' => ['sometimes', 'nullable', 'uuid', 'exists:' . $connection . '.protocolo.lote,uuid'],
            'codigo' => ['sometimes', 'nullable', 'string', 'max:80'],
            'barcode' => ['sometimes', 'nullable', 'string', 'max:20'],
            'recepcao' => ['sometimes', 'boolean'],
            'data_recepcao' => ['sometimes', 'nullable', 'date'],
            'pre_triagem' => ['sometimes', 'boolean'],
            'triagem' => ['sometimes', 'boolean'],
            'data_triagem' => ['sometimes', 'nullable', 'date'],
            'expedicao' => ['sometimes', 'boolean'],
            'data_expedicao' => ['sometimes', 'nullable', 'date'],
            'pessoa_remetente_uuid' => ['sometimes', 'nullable', 'uuid', 'exists:' . $connection . '.crm.pessoa,uuid'],
            'pessoa_destinatario_uuid' => ['sometimes', 'nullable', 'uuid', 'exists:' . $connection . '.crm.pessoa,uuid'],
            'cancelado' => ['sometimes', 'boolean'],
            'data_criacao' => ['sometimes', 'nullable', 'date'],
            'despacho' => ['sometimes', 'boolean'],
            'data_despacho' => ['sometimes', 'nullable', 'date'],
            'finalizado' => ['sometimes', 'boolean'],
            'observacao' => ['sometimes', 'nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return (new StoreProtocoloRequest())->messages();
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach (['lote_uuid', 'codigo', 'barcode', 'pessoa_remetente_uuid', 'pessoa_destinatario_uuid', 'observacao'] as $key) {
            if ($this->has($key)) {
                $merge[$key] = $this->normalizeNullableString($key);
            }
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    private function normalizeNullableString(string $key): ?string
    {
        if (! $this->has($key)) {
            return null;
        }

        $value = trim((string) $this->input($key, ''));

        return $value === '' ? null : $value;
    }
}
