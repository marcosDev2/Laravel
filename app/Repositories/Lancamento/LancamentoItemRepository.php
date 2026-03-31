<?php

namespace App\Repositories\Lancamento;

use App\Models\Faturamento\LancamentoItem;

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

    public function update(LancamentoItem $item, array $data): LancamentoItem
    {
        $item->update($data);

        return $item->refresh();
    }

    public function createItem(array $data): LancamentoItem
    {
        return LancamentoItem::create($data);
    }
}
