<?php

namespace App\Http\Requests\Faturamento\ParametroAppConsumo\Pessoa;

use App\Enums\OrigemParametroAppConsumo;
use App\Enums\TipoPagamentoConsumo;
use App\Enums\TipoParceiroAppConsumo;
use App\Http\Requests\Faturamento\ParametroAppConsumo\Concerns\NormalizesParametroAppConsumoInput;
use App\Models\Comercial\TabelaDeApoio\ProdutoServico;
use App\Models\Crm\Pessoa;
use App\Models\Faturamento\ParametroAppConsumoDefault;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateParametroAppConsumoPessoaRequest extends FormRequest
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
        $origens = collect(OrigemParametroAppConsumo::cases())->map(fn (OrigemParametroAppConsumo $case) => $case->value)->all();

        return [
            'pessoa_uuid' => [
                'sometimes',
                'required',
                'uuid',
                Rule::exists(Pessoa::class, 'uuid')->whereNull('deleted_at'),
            ],
            'tipo_parceiro' => ['sometimes', 'required', Rule::in($tiposParceiro)],
            'produto_servicos_uuid' => [
                'sometimes',
                'required',
                'uuid',
                Rule::exists(ProdutoServico::class, 'uuid')->whereNull('deleted_at'),
            ],
            'taxa' => ['sometimes', 'required', 'numeric', 'min:0', 'max:999.99'],
            'max_consumos_total' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'max_consumos_dia' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'tipo_pagamento_default' => ['sometimes', 'nullable', Rule::in($tiposPagamento)],
            'origem' => ['sometimes', 'nullable', Rule::in($origens)],
            'parametro_app_consumo_default_uuid' => [
                'sometimes',
                'nullable',
                'uuid',
                Rule::exists(ParametroAppConsumoDefault::class, 'uuid'),
            ],
        ];
    }
}
