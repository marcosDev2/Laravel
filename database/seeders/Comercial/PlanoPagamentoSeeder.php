<?php

namespace Database\Seeders\Comercial;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PlanoPagamentoSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $rows = [
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.plano_pagamento.30-dias'),
                'ativo' => true,
                'nome' => '30 DIAS',
                'parcela_quantidade' => 1,
                'parcela_prazo' => 30,
                'deleted_at' => null,
            ],
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.plano_pagamento.30-60'),
                'ativo' => true,
                'nome' => '30/60',
                'parcela_quantidade' => 2,
                'parcela_prazo' => 30,
                'deleted_at' => null,
            ],
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.plano_pagamento.30-60-90'),
                'ativo' => true,
                'nome' => '30/60/90',
                'parcela_quantidade' => 3,
                'parcela_prazo' => 30,
                'deleted_at' => null,
            ],
        ];

        $rows = array_map(static function (array $row) use ($now): array {
            return array_merge($row, [
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }, $rows);

        DB::table('comercial.plano_pagamento')->upsert(
            $rows,
            ['uuid'],
            [
                'ativo',
                'nome',
                'parcela_quantidade',
                'parcela_prazo',
                'deleted_at',
                'updated_at',
            ]
        );
    }
}
