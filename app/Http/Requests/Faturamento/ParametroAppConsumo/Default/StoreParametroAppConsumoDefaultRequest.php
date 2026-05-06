<?php

namespace App\Http\Requests\Faturamento\ParametroAppConsumo\Default;

use App\Enums\TipoPagamentoConsumo;
use App\Enums\TipoParceiroAppConsumo;
use App\Http\Requests\Faturamento\ParametroAppConsumo\Concerns\NormalizesParametroAppConsumoInput;
use App\Models\Comercial\TabelaDeApoio\ProdutoServico;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreParametroAppConsumoDefaultRequest extends FormRequest
{
    use NormalizesParametroAppConsumoInput;

    protected function prepareForValidation(): void
    {
        $this->normalizeParametroAppConsumoInput();
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tiposParceiro = collect(TipoParceiroAppConsumo::cases())->map(fn (TipoParceiroAppConsumo $case) => $case->value)->all();
        $tiposPagamento = collect(TipoPagamentoConsumo::cases())->map(fn (TipoPagamentoConsumo $case) => $case->value)->all();

        return [
            'tipo_parceiro' => ['required', Rule::in($tiposParceiro)],
            'produto_servicos_uuid' => [
                'required',
                'uuid',
                Rule::exists(ProdutoServico::class, 'uuid')->whereNull('deleted_at'),
            ],
            'taxa' => ['required', 'numeric', 'min:0', 'max:999.99'],
            'max_consumos_total' => ['nullable', 'integer', 'min:1'],
            'max_consumos_dia' => ['nullable', 'integer', 'min:1'],
            'tipo_pagamento_default' => ['nullable', Rule::in($tiposPagamento)],
        ];
    }
}
