<?php

namespace Database\Seeders\Faturamento;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LancamentoItemSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $docs = ConferenciaSeedHelper::numeroDocs(20);
        $produtos = ConferenciaSeedHelper::produtos();

        $tipos = ['SD', 'AD', 'AD1', 'AD2'];
        $rows = [];

        foreach ($docs as $index => $numeroDoc) {
            $produtoUuid = $produtos[$index % count($produtos)];

            foreach ($tipos as $codigo) {
                $rows[] = [
                    'uuid' => ConferenciaSeedHelper::uuid("item|{$numeroDoc}|{$codigo}"),
                    'numero_doc' => $numeroDoc,
                    'produto_uuid' => $produtoUuid,
                    'lancamento_uuid' => ConferenciaSeedHelper::uuid("lancamento|{$numeroDoc}|{$codigo}"),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        DB::table('faturamento.lancamento_item')->upsert(
            $rows,
            ['uuid'],
            ['numero_doc', 'produto_uuid', 'lancamento_uuid', 'updated_at']
        );
    }
}
