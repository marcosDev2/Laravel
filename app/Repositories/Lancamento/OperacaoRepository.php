<?php

namespace App\Repositories\Lancamento;

use Illuminate\Support\Facades\DB;

class OperacaoRepository
{
    public function hasFaturadaByLancamentoItemUuid(string $lancamentoItemUuid): bool
    {
        return DB::table('lancamento.operacoes')
            ->where('lancamento_item_uuid', $lancamentoItemUuid)
            ->where(function ($query) {
                $query->where('faturado', true)
                    ->orWhereNotNull('fatura_uuid');
            })
            ->exists();
    }

    public function hasFaturaVinculadaByLancamentoItemUuid(string $lancamentoItemUuid): bool
    {
        return DB::table('lancamento.operacoes')
            ->where('lancamento_item_uuid', $lancamentoItemUuid)
            ->whereNotNull('fatura_uuid')
            ->exists();
    }
}
