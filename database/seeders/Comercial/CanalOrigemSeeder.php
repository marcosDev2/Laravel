<?php

namespace Database\Seeders\Comercial;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CanalOrigemSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $rows = [
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.canal_origem.indicacao'),
                'nome' => 'INDICACAO',
                'ativo' => true,
                'deleted_at' => null,
            ],
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.canal_origem.site'),
                'nome' => 'SITE',
                'ativo' => true,
                'deleted_at' => null,
            ],
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.canal_origem.parceiro'),
                'nome' => 'PARCEIRO',
                'ativo' => true,
                'deleted_at' => null,
            ],
        ];

        $rows = array_map(static function (array $row) use ($now): array {
            return array_merge($row, [
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }, $rows);

        DB::table('comercial.canal_origem')->upsert(
            $rows,
            ['uuid'],
            ['nome', 'ativo', 'deleted_at', 'updated_at']
        );
    }
}
