<?php

namespace Database\Seeders\Comercial;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TipoFaturamentoSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $tipos = [
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.emissao'),
                'ativo' => true,
                'nome' => 'SEMANAL',
                'origem' => 'EMISSAO',
                'deleted_at' => null,
            ],
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.consumo'),
                'ativo' => true,
                'nome' => 'SEMANAL',
                'origem' => 'CONSUMO',
                'deleted_at' => null,
            ],
        ];

        $tipos = array_map(static function (array $row) use ($now): array {
            return array_merge($row, [
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }, $tipos);

        DB::table('comercial.tipo_faturamento')->upsert(
            $tipos,
            ['uuid'],
            ['ativo', 'nome', 'origem', 'deleted_at', 'updated_at']
        );

        $dias = [
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.emissao.dia-2'),
                'tipo_faturamento_uuid' => ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.emissao'),
                'dias' => 2,
            ],
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.emissao.dia-5'),
                'tipo_faturamento_uuid' => ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.emissao'),
                'dias' => 5,
            ],
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.consumo.dia-3'),
                'tipo_faturamento_uuid' => ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.consumo'),
                'dias' => 3,
            ],
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.consumo.dia-6'),
                'tipo_faturamento_uuid' => ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.consumo'),
                'dias' => 6,
            ],
        ];

        $dias = array_map(static function (array $row) use ($now): array {
            return array_merge($row, [
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }, $dias);

        DB::table('comercial.tipo_faturamento_dias')->upsert(
            $dias,
            ['uuid'],
            ['tipo_faturamento_uuid', 'dias', 'updated_at']
        );

        $execucaoDias = [
            ['seed' => 'comercial.tipo_faturamento.semanal.emissao.dia-2.exec-1', 'dia_seed' => 'comercial.tipo_faturamento.semanal.emissao.dia-2', 'dias' => 1],
            ['seed' => 'comercial.tipo_faturamento.semanal.emissao.dia-2.exec-2', 'dia_seed' => 'comercial.tipo_faturamento.semanal.emissao.dia-2', 'dias' => 2],
            ['seed' => 'comercial.tipo_faturamento.semanal.emissao.dia-5.exec-3', 'dia_seed' => 'comercial.tipo_faturamento.semanal.emissao.dia-5', 'dias' => 3],
            ['seed' => 'comercial.tipo_faturamento.semanal.emissao.dia-5.exec-4', 'dia_seed' => 'comercial.tipo_faturamento.semanal.emissao.dia-5', 'dias' => 4],
            ['seed' => 'comercial.tipo_faturamento.semanal.emissao.dia-5.exec-5', 'dia_seed' => 'comercial.tipo_faturamento.semanal.emissao.dia-5', 'dias' => 5],
            ['seed' => 'comercial.tipo_faturamento.semanal.emissao.dia-5.exec-6', 'dia_seed' => 'comercial.tipo_faturamento.semanal.emissao.dia-5', 'dias' => 6],
            ['seed' => 'comercial.tipo_faturamento.semanal.emissao.dia-5.exec-7', 'dia_seed' => 'comercial.tipo_faturamento.semanal.emissao.dia-5', 'dias' => 7],
            ['seed' => 'comercial.tipo_faturamento.semanal.consumo.dia-3.exec-1', 'dia_seed' => 'comercial.tipo_faturamento.semanal.consumo.dia-3', 'dias' => 1],
            ['seed' => 'comercial.tipo_faturamento.semanal.consumo.dia-3.exec-2', 'dia_seed' => 'comercial.tipo_faturamento.semanal.consumo.dia-3', 'dias' => 2],
            ['seed' => 'comercial.tipo_faturamento.semanal.consumo.dia-3.exec-3', 'dia_seed' => 'comercial.tipo_faturamento.semanal.consumo.dia-3', 'dias' => 3],
            ['seed' => 'comercial.tipo_faturamento.semanal.consumo.dia-6.exec-4', 'dia_seed' => 'comercial.tipo_faturamento.semanal.consumo.dia-6', 'dias' => 4],
            ['seed' => 'comercial.tipo_faturamento.semanal.consumo.dia-6.exec-5', 'dia_seed' => 'comercial.tipo_faturamento.semanal.consumo.dia-6', 'dias' => 5],
            ['seed' => 'comercial.tipo_faturamento.semanal.consumo.dia-6.exec-6', 'dia_seed' => 'comercial.tipo_faturamento.semanal.consumo.dia-6', 'dias' => 6],
            ['seed' => 'comercial.tipo_faturamento.semanal.consumo.dia-6.exec-7', 'dia_seed' => 'comercial.tipo_faturamento.semanal.consumo.dia-6', 'dias' => 7],
        ];

        $execucaoDias = array_map(static function (array $row) use ($now): array {
            return [
                'uuid' => ComercialSeedHelper::uuid($row['seed']),
                'tipo_faturamento_dia_uuid' => ComercialSeedHelper::uuid($row['dia_seed']),
                'dias' => $row['dias'],
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }, $execucaoDias);

        DB::table('comercial.tipo_faturamento_execucao_dias')->upsert(
            $execucaoDias,
            ['uuid'],
            ['tipo_faturamento_dia_uuid', 'dias', 'updated_at']
        );
    }
}
