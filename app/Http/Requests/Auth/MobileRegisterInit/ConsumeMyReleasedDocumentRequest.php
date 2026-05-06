<?php

namespace App\Http\Requests\Auth\MobileRegisterInit;

use App\Enums\TipoPagamentoConsumo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConsumeMyReleasedDocumentRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $lancamentoItemUuid = $this->route('lancamento_item_uuid');

        if (is_string($lancamentoItemUuid) && trim($lancamentoItemUuid) !== '') {
            $this->merge(['lancamento_item_uuid' => $lancamentoItemUuid]);
        }

        if ($this->has('peso_chegada') && is_string($this->input('peso_chegada')) && trim((string) $this->input('peso_chegada')) === '') {
            $this->merge(['peso_chegada' => null]);
        }

        if ($this->has('valor_consumo') && is_string($this->input('valor_consumo')) && trim((string) $this->input('valor_consumo')) === '') {
            $this->merge(['valor_consumo' => null]);
        }

        if ($this->has('pix_uuid') && is_string($this->input('pix_uuid')) && trim((string) $this->input('pix_uuid')) === '') {
            $this->merge(['pix_uuid' => null]);
        }

        if ($this->has('dado_bancario_uuid') && is_string($this->input('dado_bancario_uuid')) && trim((string) $this->input('dado_bancario_uuid')) === '') {
            $this->merge(['dado_bancario_uuid' => null]);
        }

        if ($this->has('tipo_pagamento') && is_string($this->input('tipo_pagamento'))) {
            $this->merge(['tipo_pagamento' => trim((string) $this->input('tipo_pagamento'))]);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'lancamento_item_uuid' => ['required', 'uuid'],
            'peso_chegada' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:99999'],
            'valor_consumo' => ['sometimes', 'nullable', 'numeric', 'gt:0', 'max:99999.99'],
            'tipo_pagamento' => ['required', Rule::in(collect(TipoPagamentoConsumo::cases())->map(fn (TipoPagamentoConsumo $case) => $case->value)->all())],
            'pix_uuid' => ['nullable', 'uuid', 'required_if:tipo_pagamento,'.TipoPagamentoConsumo::PIX->value],
            'dado_bancario_uuid' => ['nullable', 'uuid', 'required_if:tipo_pagamento,'.TipoPagamentoConsumo::DEPOSITO_CONTA->value],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $tipoPagamento = $this->input('tipo_pagamento');

            if ($tipoPagamento === TipoPagamentoConsumo::PIX->value && $this->filled('dado_bancario_uuid')) {
                $validator->errors()->add('dado_bancario_uuid', 'Dado bancario so deve ser informado quando o tipo de pagamento for deposito em conta.');
            }

            if ($tipoPagamento === TipoPagamentoConsumo::DEPOSITO_CONTA->value && $this->filled('pix_uuid')) {
                $validator->errors()->add('pix_uuid', 'PIX so deve ser informado quando o tipo de pagamento for pix.');
            }
        });
    }
}
