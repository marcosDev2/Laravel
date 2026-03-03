<?php

namespace Database\Seeders\Faturamento;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LancamentoSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $docs = ConferenciaSeedHelper::numeroDocs(20);
        $rows = [];
        $produtos = ConferenciaSeedHelper::produtos();

        foreach ($docs as $index => $numeroDoc) {
            $produtoUuid = $produtos[$index % count($produtos)];
            $rows[] = [
                'uuid' => ConferenciaSeedHelper::uuid("lancamento|{$numeroDoc}"),
                'numero_doc' => $numeroDoc,
                'produto_uuid' => $produtoUuid,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('faturamento.lancamento')->upsert(
            $rows,
            ['uuid'],
            [
                'numero_doc',
                'produto_uuid',
                'updated_at',
            ]
        );
    }
}
