<?php

namespace App\Repositories\Faturamento;

use App\Models\Faturamento\FaturaItem;
use Illuminate\Support\Collection;

class FaturaItemRepository
{
    public function create(array $attributes): FaturaItem
    {
        return FaturaItem::query()->create($attributes);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    public function insertMany(array $items): void
    {
        FaturaItem::query()->insert($items);
    }

    public function listByFaturaUuid(string $faturaUuid): Collection
    {
        return FaturaItem::query()
            ->where('fatura_uuid', $faturaUuid)
            ->orderBy('data_origem')
            ->get();
    }

    public function existsByLancamentoItemUuid(string $lancamentoItemUuid): bool
    {
        return FaturaItem::query()
            ->where('lancamento_item_uuid', $lancamentoItemUuid)
            ->exists();
    }

    public function existsByOperacaoUuid(string $operacaoUuid): bool
    {
        return FaturaItem::query()
            ->where('operacao_uuid', $operacaoUuid)
            ->exists();
    }
}
