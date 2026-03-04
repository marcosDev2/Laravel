<?php

namespace App\Repositories\Faturamento;

use App\Models\Faturamento\LancamentoItem;

class LancamentoItemRepository
{
    public function findByUuidOrFail(string $uuid): LancamentoItem
    {
        return LancamentoItem::query()->where('uuid', $uuid)->firstOrFail();
    }
}
