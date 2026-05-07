<?php

namespace App\Repositories\Faturamento;

use App\Repositories\Lancamento\OperacaoRepository as BaseOperacaoRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OperacaoRepository extends BaseOperacaoRepository
{
    public function listEligibleForFatura(array $context): Collection
    {
        $tipoDocumentoUuids = $context['tipo_documento_uuids'] ?? [];

        if ($tipoDocumentoUuids === []) {
            return collect();
        }

        return DB::table('lancamento.operacoes as op')
            ->join('lancamento.lancamento_item as li', 'li.uuid', '=', 'op.lancamento_item_uuid')
            ->join('lancamento.lancamento as l', 'l.uuid', '=', 'li.lancamento_uuid')
            ->join('faturamento.tipo_documento as td', 'td.uuid', '=', 'li.tipo_documento_uuid')
            ->select([
                'op.uuid as operacao_uuid',
                'li.lancamento_uuid',
                'li.uuid as lancamento_item_uuid',
                'li.tipo_documento_uuid',
                'td.nome as tipo_documento_nome',
                'l.numero_doc as numero_documento',
                'op.data_utilizacao as data_origem',
                'op.valor_utilizado as valor_origem',
                'op.valor_taxa_beneficiario as valor_taxa_snapshot',
                'op.taxa_percentual_snapshot',
                'op.parametro_app_consumo_pessoa_uuid',
                'op.beneficiario_uuid',
            ])
            ->where('op.beneficiario_uuid', $context['pessoa_uuid'])
            ->where('l.produto_uuid', $context['produto_servicos_uuid'])
            ->whereIn('li.tipo_documento_uuid', $tipoDocumentoUuids)
            ->whereDate('op.data_utilizacao', '<=', $context['data_referencia'])
            ->where('li.conferido', true)
            ->where('li.lancamento_status', 'A')
            ->where(function ($query) {
                $query->whereNull('op.fatura_uuid')
                    ->where(function ($booleanQuery) {
                        $booleanQuery->where('op.faturado', false)
                            ->orWhereNull('op.faturado');
                    });
            })
            ->whereNotExists(function ($subQuery) {
                $subQuery->from('faturamento.fatura_item as fi')
                    ->selectRaw('1')
                    ->whereColumn('fi.operacao_uuid', 'op.uuid');
            })
            ->orderBy('op.data_utilizacao')
            ->orderBy('op.uuid')
            ->get();
    }

    public function markAsFaturado(array $uuids, string $faturaUuid): int
    {
        if ($uuids === []) {
            return 0;
        }

        return DB::table('lancamento.operacoes')
            ->whereIn('uuid', $uuids)
            ->update([
                'faturado' => true,
                'fatura_uuid' => $faturaUuid,
                'updated_at' => now(),
            ]);
    }
}
