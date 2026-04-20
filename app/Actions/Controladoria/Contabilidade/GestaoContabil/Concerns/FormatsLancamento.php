<?php

namespace App\Actions\Controladoria\Contabilidade\GestaoContabil\Concerns;

use App\Models\Controladoria\Contabilidade\GestaoContabil\Lancamento;
use App\Models\Controladoria\Contabilidade\GestaoContabil\LancamentoDetalhado;

trait FormatsLancamento
{
    protected function formatLancamento(Lancamento $lancamento): array
    {
        $lancamento->loadMissing([
            'empresa.pessoa',
            'pessoa',
            'detalhes.historico',
            'detalhes.conta',
        ]);

        return [
            'id' => $lancamento->id,
            'uuid' => $lancamento->uuid,
            'uuid_pessoa' => $lancamento->empresa?->pessoa_uuid,
            'empresa_nome' => $lancamento->empresa?->pessoa?->nome,
            'pessoa_uuid' => $lancamento->pessoa?->uuid,
            'pessoa_nome' => $lancamento->pessoa?->nome,
            'valor' => $this->formatValor($lancamento->valor),
            'data_lancamento' => optional($lancamento->data_lancamento)->format('Y-m-d'),
            'documento' => $lancamento->documento,
            'created_at' => optional($lancamento->created_at)->toAtomString(),
            'updated_at' => optional($lancamento->updated_at)->toAtomString(),
            'detalhes' => $lancamento->detalhes->values()->map(function ($detalhe, int $index) {
                return [
                    'uuid' => $detalhe->uuid,
                    'historico_uuid' => $detalhe->historico?->uuid ?? $detalhe->historico_uuid,
                    'historico_nome' => $detalhe->historico?->descricao,
                    'conta_uuid' => $detalhe->conta_uuid,
                    'conta_nome' => $detalhe->conta?->descricao,
                    'indice' => $detalhe->conta?->indice,
                    'tipo_lancamento_detalhado' => $this->formatTipoDetalhe($detalhe->tipo_lancamento_detalhado),
                    'valor' => $this->formatValor($detalhe->valor),
                ];
            })->all(),
        ];
    }

    protected function formatValor(float|string|null $valor): string
    {
        return number_format((float) $valor, 2, '.', '');
    }

    protected function formatTipoDetalhe(int|string|null $tipo): ?string
    {
        return match ((int) $tipo) {
            LancamentoDetalhado::TIPO_DEBITO => 'D',
            LancamentoDetalhado::TIPO_CREDITO => 'C',
            default => null,
        };
    }
}
