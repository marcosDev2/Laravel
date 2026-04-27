<?php

namespace App\Actions\Comercial\TabelaDeApoio\TipoFaturamento\Concerns;

use App\Models\Comercial\TabelaDeApoio\TipoFaturamento;
use App\Models\Comercial\TabelaDeApoio\TipoFaturamentoDia;
use App\Models\Comercial\TabelaDeApoio\TipoFaturamentoExecucaoDia;

trait FormatsTipoFaturamento
{
    protected function formatTipoFaturamento(TipoFaturamento $tipoFaturamento): array
    {
        $origensAgrupadas = $tipoFaturamento->origemDocumentos->groupBy('nome_origem');

        return [
            'uuid' => $tipoFaturamento->uuid,
            'nome' => $tipoFaturamento->nome,
            'origem' => collect(['EMISSAO', 'CONSUMO'])
                ->map(function (string $nomeOrigem) use ($origensAgrupadas) {
                    $documentos = $origensAgrupadas->get($nomeOrigem);

                    if ($documentos === null || $documentos->isEmpty()) {
                        return null;
                    }

                    return [
                        'nome_origem' => $nomeOrigem,
                        'documentos_uuid' => $documentos
                            ->pluck('tipo_documento_uuid')
                            ->sort()
                            ->values()
                            ->all(),
                    ];
                })
                ->filter()
                ->values()
                ->all(),
            'ativo' => (bool) $tipoFaturamento->ativo,
            'dias' => $tipoFaturamento->dias
                ->sortBy('dias')
                ->values()
                ->map(fn (TipoFaturamentoDia $dia) => $this->formatTipoFaturamentoDia($dia))
                ->all(),
            'created_at' => $tipoFaturamento->created_at?->toJSON(),
            'updated_at' => $tipoFaturamento->updated_at?->toJSON(),
            'deleted_at' => $tipoFaturamento->deleted_at?->toJSON(),
        ];
    }

    protected function formatTipoFaturamentoCollection(array $tiposFaturamento): array
    {
        return array_map(fn (TipoFaturamento $tipoFaturamento) => $this->formatTipoFaturamento($tipoFaturamento), $tiposFaturamento);
    }

    private function formatTipoFaturamentoDia(TipoFaturamentoDia $dia): array
    {
        return [
            'dia' => (int) $dia->dias,
            'plano_pagamento_uuid' => $dia->plano_pagamento_uuid,
            'execucao_dias' => $dia->execucaoDias
                ->sortBy('dias')
                ->values()
                ->map(fn (TipoFaturamentoExecucaoDia $execucaoDia) => (int) $execucaoDia->dias)
                ->all(),
        ];
    }
}
