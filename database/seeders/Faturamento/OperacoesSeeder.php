<?php

namespace Database\Seeders\Faturamento;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OperacoesSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $docs = ConferenciaSeedHelper::numeroDocs(10);

        $tipos = ['SD', 'AD', 'AD1', 'AD2'];
        $rows = [];

        foreach ($docs as $index => $numeroDoc) {
            $i = $index + 1;
            $beneficiarioUuid = $i % 2 === 1 ? ConferenciaSeedHelper::BENEFICIARIO_A : ConferenciaSeedHelper::BENEFICIARIO_B;
            $dataUtilizacao = $now->copy()->subDays(15 - $i)->toDateString();

            foreach ($tipos as $codigo) {
                $isSaldo = $codigo === 'SD';
                $valorBase = $isSaldo ? 1000 + ($i * 15) : 300 + ($i * 5);
                $valorUtilizado = $isSaldo ? $valorBase : round($valorBase * 0.6, 2);

                $rows[] = [
                    'uuid' => ConferenciaSeedHelper::uuid("operacao|{$numeroDoc}|{$codigo}"),
                    'valor_utilizado' => $valorUtilizado,
                    'valor_taxa_beneficiario' => $isSaldo ? 0 : 5.00,
                    'data_utilizacao' => $dataUtilizacao,
                    'faturado' => false,
                    'beneficiario_uuid' => $beneficiarioUuid,
                    'fatura_uuid' => null,
                    'lancamento_uuid' => ConferenciaSeedHelper::uuid("lancamento|{$numeroDoc}|{$codigo}"),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        DB::table('faturamento.operacoes')->upsert(
            $rows,
            ['uuid'],
            [
                'valor_utilizado',
                'valor_taxa_beneficiario',
                'data_utilizacao',
                'faturado',
                'beneficiario_uuid',
                'fatura_uuid',
                'lancamento_uuid',
                'updated_at',
            ]
        );
    }
}
