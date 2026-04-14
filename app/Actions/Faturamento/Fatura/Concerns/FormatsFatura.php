<?php

namespace App\Actions\Faturamento\Fatura\Concerns;

use App\Models\Crm\Pessoa;
use App\Models\Faturamento\Fatura;
use App\Models\Faturamento\FaturaItem;

trait FormatsFatura
{
    protected function formatFatura(Fatura $fatura, bool $includeItems = false): array
    {
        $payload = [
            'uuid' => $fatura->uuid,
            'serial' => $fatura->serial !== null ? (int) $fatura->serial : null,
            'pessoa_uuid' => $fatura->pessoa_uuid,
            'pessoa_nome' => $this->resolvePessoaNome($fatura->pessoa),
            'produto_servicos_uuid' => $fatura->produto_servicos_uuid,
            'produto_servicos_nome' => $fatura->produtoServico?->nome,
            'parametro_fatura_uuid' => $fatura->parametro_fatura_uuid,
            'plano_pagamento_uuid' => $fatura->plano_pagamento_uuid,
            'plano_pagamento_nome' => $fatura->planoPagamento?->nome,
            'tipo_faturamento_uuid' => $fatura->tipo_faturamento_uuid,
            'tipo_faturamento_nome' => $fatura->tipoFaturamento?->nome,
            'data' => $fatura->data?->format('Y-m-d'),
            'regra_origem' => $fatura->regra_origem,
            'tipo' => $fatura->tipo,
            'status' => $fatura->status,
            'periodo_inicio' => $fatura->periodo_inicio?->format('Y-m-d'),
            'periodo_fim' => $fatura->periodo_fim?->format('Y-m-d'),
            'data_vencimento' => $fatura->data_vencimento?->format('Y-m-d'),
            'taxa_snapshot' => $this->formatDecimal($fatura->taxa_snapshot),
            'valor_bruto' => $this->formatDecimal($fatura->valor_bruto),
            'valor_taxa' => $this->formatDecimal($fatura->valor_taxa),
            'valor_final' => $this->formatDecimal($fatura->valor_final),
            'envio_valor' => $this->formatDecimal($fatura->envio_valor),
            'financeiro_integrado' => (bool) $fatura->financeiro_integrado,
            'financeiro_fatura_uuid' => $fatura->financeiro_fatura_uuid,
            'created_at' => $fatura->created_at?->toJSON(),
            'updated_at' => $fatura->updated_at?->toJSON(),
        ];

        if ($includeItems) {
            $payload['itens'] = $fatura->itens
                ->sortBy('data_origem')
                ->values()
                ->map(fn (FaturaItem $item) => $this->formatFaturaItem($item))
                ->all();
        } else {
            $payload['itens_count'] = $fatura->relationLoaded('itens')
                ? $fatura->itens->count()
                : ($fatura->itens_count ?? null);
        }

        return $payload;
    }

    /**
     * @param  array<int, Fatura>  $faturas
     * @return array<int, array<string, mixed>>
     */
    protected function formatFaturaCollection(array $faturas, bool $includeItems = false): array
    {
        return array_map(
            fn (Fatura $fatura) => $this->formatFatura($fatura, $includeItems),
            $faturas
        );
    }

    protected function formatFaturaItem(FaturaItem $item): array
    {
        return [
            'uuid' => $item->uuid,
            'fato_gerador_tipo' => $item->fato_gerador_tipo,
            'lancamento_uuid' => $item->lancamento_uuid,
            'lancamento_item_uuid' => $item->lancamento_item_uuid,
            'operacao_uuid' => $item->operacao_uuid,
            'numero_documento' => $item->lancamento?->numero_doc,
            'tipo_documento_uuid' => $item->tipo_documento_uuid,
            'tipo_documento_nome' => $item->tipoDocumento?->nome,
            'data_origem' => $item->data_origem?->format('Y-m-d'),
            'valor_origem' => $this->formatDecimal($item->valor_origem),
            'valor_taxa' => $this->formatDecimal($item->valor_taxa),
            'valor_total' => $this->formatDecimal($item->valor_total),
            'metadata' => $item->metadata,
        ];
    }

    protected function formatDecimal(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }

    protected function resolvePessoaNome(?Pessoa $pessoa): ?string
    {
        if ($pessoa === null) {
            return null;
        }

        return $pessoa->juridica?->nome_fantasia
            ?? $pessoa->nome;
    }
}
