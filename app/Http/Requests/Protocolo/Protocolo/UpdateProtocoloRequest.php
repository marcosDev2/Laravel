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
            'status' => ['sometimes', 'nullable', 'string', 'in:ABERTO,RECEPCIONADO,PRE_TRIAGEM,TRIAGEM,PRE_EXPEDICAO,EXPEDICAO,CHEGOU,FINALIZADO,CANCELADO'],
            'pessoa_remetente_uuid' => ['sometimes', 'nullable', 'uuid', 'exists:' . $connection . '.crm.pessoa,uuid'],
            'pessoa_destinatario_uuid' => ['sometimes', 'nullable', 'uuid', 'exists:' . $connection . '.crm.pessoa,uuid'],
            'data_criacao' => ['sometimes', 'nullable', 'date'],
            'observacoes' => ['sometimes', 'nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return (new StoreProtocoloRequest())->messages();
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach (['lote_uuid', 'codigo', 'barcode', 'pessoa_remetente_uuid', 'pessoa_destinatario_uuid', 'observacoes'] as $key) {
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
