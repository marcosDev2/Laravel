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
        $connection = config('database.default');

        return [
            'lote_uuid.required' => 'O UUID do lote e obrigatorio.',
            'lote_uuid.uuid' => 'O UUID do lote deve ser valido.',
            'lote_uuid.exists' => 'O lote informado nao foi encontrado.',
            'codigo.string' => 'O codigo do protocolo deve ser um texto valido.',
            'codigo.max' => 'O codigo do protocolo nao pode ter mais de 80 caracteres.',
            'barcode.string' => 'O barcode deve ser um texto valido.',
            'barcode.max' => 'O barcode nao pode ter mais de 20 caracteres.',
            'recepcao.boolean' => 'O campo recepcao deve ser verdadeiro ou falso.',
            'data_recepcao.date' => 'A data de recepcao deve ser uma data valida.',
            'pre_triagem.boolean' => 'O campo pre_triagem deve ser verdadeiro ou falso.',
            'triagem.boolean' => 'O campo triagem deve ser verdadeiro ou falso.',
            'data_triagem.date' => 'A data de triagem deve ser uma data valida.',
            'expedicao.boolean' => 'O campo expedicao deve ser verdadeiro ou falso.',
            'data_expedicao.date' => 'A data de expedicao deve ser uma data valida.',
            'pessoa_remetente_uuid.uuid' => 'O UUID da pessoa remetente deve ser valido.',
            'pessoa_remetente_uuid.exists' => 'A pessoa remetente informada nao foi encontrada.',
            'pessoa_destinatario_uuid.uuid' => 'O UUID da pessoa destinataria deve ser valido.',
            'pessoa_destinatario_uuid.exists' => 'A pessoa destinataria informada nao foi encontrada.',
            'cancelado.boolean' => 'O campo cancelado deve ser verdadeiro ou falso.',
            'data_criacao.date' => 'A data de criacao deve ser uma data valida.',
            'despacho.boolean' => 'O campo despacho deve ser verdadeiro ou falso.',
            'data_despacho.date' => 'A data de despacho deve ser uma data valida.',
            'finalizado.boolean' => 'O campo finalizado deve ser verdadeiro ou falso.',
            'observacao.string' => 'A observacao deve ser um texto valido.',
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
            'observacao' => $this->normalizeNullableString('observacao'),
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
