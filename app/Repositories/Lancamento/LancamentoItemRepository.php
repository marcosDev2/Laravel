<?php

namespace App\Repositories\Lancamento;

use App\Models\Faturamento\LancamentoItem;
use Illuminate\Support\Facades\DB;

class LancamentoItemRepository
{
    public function findByUuidOrFail(string $uuid): LancamentoItem
    {
        return LancamentoItem::query()->where('uuid', $uuid)->firstOrFail();
    }

    public function findConferenciaStateByUuid(string $uuid): ?LancamentoItem
    {
        return LancamentoItem::query()
            ->select([
                'uuid',
                'lancamento_status',
                'faturado_transportadora',
                'fatura_transportadora_uuid',
                'motivo_reprovacao_uuid',
                'conferido',
                'liberado',
                'data_aprovacao',
            ])
            ->where('uuid', $uuid)
            ->first();
    }

    public function updateConferenciaByUuidAndStatus(string $uuid, array $allowedStatus, array $data): int
    {
        return LancamentoItem::query()
            ->where('uuid', $uuid)
            ->whereIn('lancamento_status', $allowedStatus)
            ->update($data);
    }

    public function cancelByLancamentoUuidAndStatus(string $lancamentoUuid, array $allowedStatus): int
    {
        return LancamentoItem::query()
            ->where('lancamento_uuid', $lancamentoUuid)
            ->whereIn('lancamento_status', $allowedStatus)
            ->update([
                'lancamento_status' => 'C',
                'data_aprovacao' => null,
                'updated_at' => now(),
            ]);
    }

    public function findForPostoEdicaoByUuid(string $uuid, string $postoPessoaUuid): ?object
    {
        return DB::table('lancamento.lancamento_item as li')
            ->join('lancamento.lancamento as l', 'l.uuid', '=', 'li.lancamento_uuid')
            ->leftJoin('comercial.produto_servicos as ps', 'ps.uuid', '=', 'l.produto_uuid')
            ->join('crm.empresa as e', 'e.uuid', '=', 'li.empresa_uuid')
            ->leftJoin('faturamento.tipo_documento as td', 'td.uuid', '=', 'li.tipo_documento_uuid')
            ->select([
                'li.uuid',
                'li.lancamento_uuid',
                'l.produto_uuid',
                'ps.nome as produto_nome',
                'ps.codigo as produto_codigo',
                'li.transportadora_uuid',
                'li.tipo_documento_uuid',
                'li.liberado',
                'li.peso_chegada',
                'li.valor',
                'li.data',
                'li.conferido',
                'li.lancamento_status',
                'li.faturado_transportadora',
                'li.fatura_transportadora_uuid',
                'li.motivo_reprovacao_uuid',
                'li.data_aprovacao',
                'li.updated_at',
                'l.numero_doc',
                'e.pessoa_uuid as posto_pessoa_uuid',
                'td.nome as tipo_documento_nome',
                'td.sigla as tipo_documento_sigla',
            ])
            ->where('li.uuid', $uuid)
            ->where('e.pessoa_uuid', $postoPessoaUuid)
            ->first();
    }

    public function update(LancamentoItem $item, array $data): LancamentoItem
    {
        $item->update($data);

        return $item->refresh();
    }

    public function createItem(array $data): LancamentoItem
    {
        return LancamentoItem::create($data);
    }

    public function updateLiberadoByTipoDocumentoUuid(string $tipoDocumentoUuid, bool $liberado): int
    {
        return LancamentoItem::query()
            ->where('tipo_documento_uuid', $tipoDocumentoUuid)
            ->update([
                'liberado' => $liberado,
                'updated_at' => now(),
            ]);
    }
}
