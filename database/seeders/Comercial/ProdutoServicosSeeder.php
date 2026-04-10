<?php

namespace Database\Seeders\Comercial;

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
                'codigo' => 'CIOT',
                'ativo' => true,
                'categoria_produto_servicos_uuid' => null,
                'deleted_at' => null,
            ],
            [
                'uuid' => 'fec992f7-42a8-479e-9d5c-d3a20009baa3',
                'nome' => 'FRETE DIGITAL',
                'codigo' => 'FRETE',
                'ativo' => true,
                'categoria_produto_servicos_uuid' => null,
                'deleted_at' => null,
            ],
            [
                'uuid' => '44dbc15c-819a-4427-ac7c-c90fb652119e',
                'nome' => 'DOCUMENTO DE FRETE',
                'codigo' => 'FRETE',
                'ativo' => true,
                'categoria_produto_servicos_uuid' => null,
                'deleted_at' => null,
            ],
        ];

        $rows = array_map(function (array $row) use ($now) {
            return array_merge($row, [
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }, $rows);

        DB::table('comercial.produto_servicos')->upsert(
            $rows,
            ['uuid'],
            [
                'nome',
                'codigo',
                'ativo',
                'categoria_produto_servicos_uuid',
                'deleted_at',
                'updated_at',
            ]
        );
    }
}
