<?php

namespace App\Http\Requests\Protocolo\Protocolo;

use Illuminate\Foundation\Http\FormRequest;

class StoreProtocoloRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $connection = config('database.default');

        return [
            'lote_uuid' => ['required', 'uuid', 'exists:' . $connection . '.protocolo.lote,uuid'],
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
        $connection = config('database.default');

        return [
            'lote_uuid.required' => 'O UUID do lote e obrigatorio.',
            'lote_uuid.uuid' => 'O UUID do lote deve ser valido.',
            'lote_uuid.exists' => 'O lote informado nao foi encontrado.',
            'codigo.string' => 'O codigo do protocolo deve ser um texto valido.',
            'codigo.max' => 'O codigo do protocolo nao pode ter mais de 80 caracteres.',
            'barcode.string' => 'O barcode deve ser um texto valido.',
            'barcode.max' => 'O barcode nao pode ter mais de 20 caracteres.',
            'status.in' => 'O status do protocolo e invalido.',
            'pessoa_remetente_uuid.uuid' => 'O UUID da pessoa remetente deve ser valido.',
            'pessoa_remetente_uuid.exists' => 'A pessoa remetente informada nao foi encontrada.',
            'pessoa_destinatario_uuid.uuid' => 'O UUID da pessoa destinataria deve ser valido.',
            'pessoa_destinatario_uuid.exists' => 'A pessoa destinataria informada nao foi encontrada.',
            'data_criacao.date' => 'A data de criacao deve ser uma data valida.',
            'observacoes.string' => 'A observacao deve ser um texto valido.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'lote_uuid' => $this->normalizeNullableString('lote_uuid'),
            'codigo' => $this->normalizeNullableString('codigo'),
            'barcode' => $this->normalizeNullableString('barcode'),
            'pessoa_remetente_uuid' => $this->normalizeNullableString('pessoa_remetente_uuid'),
            'pessoa_destinatario_uuid' => $this->normalizeNullableString('pessoa_destinatario_uuid'),
            'observacoes' => $this->normalizeNullableString('observacoes'),
        ]);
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
