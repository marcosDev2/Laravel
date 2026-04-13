<?php

namespace Database\Seeders\Comercial;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TipoFaturamentoSeeder extends Seeder
{
    private const TIPO_DOCUMENTO_SALDO_UUID = 'e1616344-d559-4ee7-9363-501de9e934e8';
    private const TIPO_DOCUMENTO_ADIANTAMENTO_UUID = '4e9b2ea3-d1b4-479c-a609-482ef70a2fbd';

    public function run(): void
    {
        $now = now();

        $tipos = [
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.emissao'),
                'ativo' => true,
                'nome' => 'SEMANAL EMISSAO',
                'deleted_at' => null,
            ],
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.consumo'),
                'ativo' => true,
                'nome' => 'SEMANAL CONSUMO',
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
            ['ativo', 'nome', 'deleted_at', 'updated_at']
        );

        $origemDocumentos = [
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.emissao.origem.emissao.saldo'),
                'tipo_faturamento_uuid' => ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.emissao'),
                'nome_origem' => 'EMISSAO',
                'tipo_documento_uuid' => self::TIPO_DOCUMENTO_SALDO_UUID,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.consumo.origem.consumo.adiantamento'),
                'tipo_faturamento_uuid' => ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.consumo'),
                'nome_origem' => 'CONSUMO',
                'tipo_documento_uuid' => self::TIPO_DOCUMENTO_ADIANTAMENTO_UUID,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        DB::table('comercial.tipo_faturamento_origem_documento')->upsert(
            $origemDocumentos,
            ['uuid'],
            ['tipo_faturamento_uuid', 'nome_origem', 'tipo_documento_uuid', 'updated_at']
        );

        $dias = [
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.emissao.dia-2'),
                'tipo_faturamento_uuid' => ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.emissao'),
                'plano_pagamento_uuid' => ComercialSeedHelper::uuid('comercial.plano_pagamento.30-dias'),
                'dias' => 2,
            ],
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.emissao.dia-5'),
                'tipo_faturamento_uuid' => ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.emissao'),
                'plano_pagamento_uuid' => ComercialSeedHelper::uuid('comercial.plano_pagamento.30-dias'),
                'dias' => 5,
            ],
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.consumo.dia-3'),
                'tipo_faturamento_uuid' => ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.consumo'),
                'plano_pagamento_uuid' => ComercialSeedHelper::uuid('comercial.plano_pagamento.30-60'),
                'dias' => 3,
            ],
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.consumo.dia-6'),
                'tipo_faturamento_uuid' => ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.consumo'),
                'plano_pagamento_uuid' => ComercialSeedHelper::uuid('comercial.plano_pagamento.30-60'),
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
            ['tipo_faturamento_uuid', 'plano_pagamento_uuid', 'dias', 'updated_at']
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
