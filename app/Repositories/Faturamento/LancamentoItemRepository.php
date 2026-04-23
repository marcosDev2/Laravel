<?php

namespace App\Repositories\Faturamento;

use App\Repositories\Lancamento\LancamentoItemRepository as BaseLancamentoItemRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LancamentoItemRepository extends BaseLancamentoItemRepository
{
    public function listEligibleForFatura(array $context): Collection
    {
        $tipoDocumentoUuids = $context['tipo_documento_uuids'] ?? [];

        if ($tipoDocumentoUuids === []) {
            return collect();
        }

        $query = DB::table('lancamento.lancamento_item as li')
            ->join('lancamento.lancamento as l', 'l.uuid', '=', 'li.lancamento_uuid')
            ->join('crm.empresa as emp', 'emp.uuid', '=', 'li.empresa_uuid')
            ->join('faturamento.tipo_documento as td', 'td.uuid', '=', 'li.tipo_documento_uuid')
            ->select([
                'li.uuid as lancamento_item_uuid',
                'li.lancamento_uuid',
                'li.tipo_documento_uuid',
                'td.nome as tipo_documento_nome',
                'l.numero_doc as numero_documento',
                'li.data as data_origem',
                'li.valor as valor_origem',
            ])
            ->where('emp.pessoa_uuid', $context['pessoa_uuid'])
            ->where('l.produto_uuid', $context['produto_servicos_uuid'])
            ->whereIn('li.tipo_documento_uuid', $tipoDocumentoUuids)
            ->whereDate('li.data', '<=', $context['data_referencia'])
            ->where('li.conferido', true)
            ->where('li.lancamento_status', 'A')
            ->where(function ($query) {
                $query->whereNull('li.fatura_transportadora_uuid')
                    ->where(function ($booleanQuery) {
                        $booleanQuery->where('li.faturado_transportadora', false)
                            ->orWhereNull('li.faturado_transportadora');
                    });
            })
            ->whereNotExists(function ($subQuery) {
                $subQuery->from('faturamento.fatura_item as fi')
                    ->selectRaw('1')
                    ->whereColumn('fi.lancamento_item_uuid', 'li.uuid');
            });

        if (($context['regra_origem'] ?? 'EMISSAO') === 'CONSUMO') {
            $query->whereExists(function ($subQuery) use ($context) {
                $subQuery->from('lancamento.operacoes as op')
                    ->selectRaw('1')
                    ->whereColumn('op.lancamento_item_uuid', 'li.uuid')
                    ->whereDate('op.data_utilizacao', '<=', $context['data_referencia']);
            });
        }

        return $query
            ->orderBy('li.data')
            ->orderBy('li.uuid')
            ->get();
    }

    public function markAsFaturado(array $uuids, string $faturaUuid): int
    {
        if ($uuids === []) {
            return 0;
        }

        return DB::table('lancamento.lancamento_item')
            ->whereIn('uuid', $uuids)
            ->update([
                'faturado_transportadora' => true,
                'fatura_transportadora_uuid' => $faturaUuid,
                'updated_at' => now(),
            ]);
    }
}
