<?php

namespace App\Actions\Controladoria\Contabilidade\GestaoContabil\Concerns;

use App\Models\Controladoria\Contabilidade\GestaoContabil\Lancamento;

trait FormatsLancamento
{
    protected function formatLancamento(Lancamento $lancamento): array
    {
        $lancamento->loadMissing([
            'empresa.pessoa',
            'pessoa',
            'detalhes.historico',
            'detalhes.contaDebito',
            'detalhes.contaCredito',
            'detalhes.centroDeCusto',
            'detalhes.contaFluxo',
        ]);

        return [
            'id' => $lancamento->id,
            'uuid' => $lancamento->uuid,
            'empresa_uuid' => $lancamento->empresa_uuid,
            'empresa_nome' => $lancamento->empresa?->pessoa?->nome,
            'pessoa_uuid' => $lancamento->pessoa?->uuid,
            'pessoa_nome' => $lancamento->pessoa?->nome,
            'valor' => $this->formatValor($lancamento->valor),
            'data_lancamento' => optional($lancamento->data_lancamento)->format('Y-m-d'),
            'documento' => $lancamento->documento,
            'created_at' => optional($lancamento->created_at)->toAtomString(),
            'updated_at' => optional($lancamento->updated_at)->toAtomString(),
            'detalhes' => $lancamento->detalhes->map(function ($detalhe) {
                return [
                    'uuid' => $detalhe->uuid,
                    'historico_uuid' => $detalhe->historico?->uuid ?? $detalhe->historico_uuid,
                    'historico_nome' => $detalhe->historico?->descricao,
                    'conta_debito_uuid' => $detalhe->conta_debito_uuid,
                    'conta_debito_nome' => $detalhe->contaDebito?->descricao,
                    'conta_credito_uuid' => $detalhe->conta_credito_uuid,
                    'conta_credito_nome' => $detalhe->contaCredito?->descricao,
                    'valor' => $this->formatValor($detalhe->valor),
                    'centro_custo_uuid' => $detalhe->centroDeCusto?->uuid ?? $detalhe->centro_custo_uuid,
                    'centro_custo_nome' => $detalhe->centroDeCusto?->descricao,
                    'conta_fluxo_uuid' => $detalhe->contaFluxo?->uuid ?? $detalhe->conta_fluxo_uuid,
                    'conta_fluxo_nome' => $detalhe->contaFluxo?->descricao,
                ];
            })->all(),
        ];
    }

    protected function formatValor(float|string|null $valor): string
    {
        return number_format((float) $valor, 2, '.', '');
    }
}
