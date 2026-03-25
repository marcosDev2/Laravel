<?php

namespace App\Repositories\Lancamento;

use Illuminate\Support\Facades\DB;

class LancamentoRepository
{
    public function findNumeroDocByUuid(string $uuid): ?string
    {
        return DB::table('lancamento.lancamento')
            ->where('uuid', $uuid)
            ->value('numero_doc');
    }

    public function updateByUuid(string $uuid, array $data): int
    {
        return DB::table('lancamento.lancamento')
            ->where('uuid', $uuid)
            ->update($data);
    }
}
