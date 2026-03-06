<?php

namespace Database\Seeders\Faturamento;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProdutoServicosSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $rows = [
            [
                'uuid' => '4bb65ad7-3beb-4b78-986c-8ee2d8d7018f',
                'nome' => 'CIOT',
                'empresa_uuid' => 'a4e7b7c4-9a4a-4a7f-8c3a-1b7b3b7a2b9f',
            ],
            [
                'uuid' => 'fec992f7-42a8-479e-9d5c-d3a20009baa3',
                'nome' => 'FRETE DIGITAL',
                'empresa_uuid' => 'a4e7b7c4-9a4a-4a7f-8c3a-1b7b3b7a2b9f',
            ],
            [
                'uuid' => '44dbc15c-819a-4427-ac7c-c90fb652119e',
                'nome' => 'DOCUMENTO DE FRETE',
                'empresa_uuid' => 'a4e7b7c4-9a4a-4a7f-8c3a-1b7b3b7a2b9f',
            ],
        ];

        $rows = array_map(function (array $row) use ($now) {
            return array_merge($row, ['created_at' => $now, 'updated_at' => $now]);
        }, $rows);

        DB::table('faturamento.produto_servicos')->upsert(
            $rows,
            ['uuid'],
            ['nome', 'empresa_uuid', 'updated_at']
        );
    }
}
