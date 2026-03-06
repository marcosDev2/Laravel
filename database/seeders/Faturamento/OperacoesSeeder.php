<?php

namespace Database\Seeders\Faturamento;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OperacoesSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $docs = ConferenciaSeedHelper::numeroDocs(20);
        $produtos = ConferenciaSeedHelper::produtos();

        $tipos = ['SD', 'AD', 'AD1', 'AD2'];
        $rows = [];

        foreach ($docs as $index => $numeroDoc) {
            $i = $index + 1;
            $beneficiarioUuid = $i % 2 === 1 ? ConferenciaSeedHelper::BENEFICIARIO_A : ConferenciaSeedHelper::BENEFICIARIO_B;
            $dataUtilizacao = $now->copy()->subDays(15 - $i)->toDateString();
            $produtoUuid = $produtos[$index % count($produtos)];

            foreach ($tipos as $codigo) {
                $isSaldo = $codigo === 'SD';
                $isAdiantamento = str_starts_with($codigo, 'AD');
                $isPartialAdiantamento = $isAdiantamento && in_array($produtoUuid, [
                    ConferenciaSeedHelper::PRODUTO_CIOT,
                    ConferenciaSeedHelper::PRODUTO_FRETE_DIGITAL,
                ], true);

                $valorBase = $isSaldo ? 1000 + ($i * 15) : 300 + ($i * 5);
                $valorUtilizado = $isPartialAdiantamento
                    ? round($valorBase * 0.6, 2)
                    : $valorBase;

                $rows[] = [
                    'uuid' => ConferenciaSeedHelper::uuid("operacao|{$numeroDoc}|{$codigo}"),
                    'valor_utilizado' => $valorUtilizado,
                    'valor_taxa_beneficiario' => $isSaldo ? 0 : 5.00,
                    'data_utilizacao' => $dataUtilizacao,
                    'faturado' => false,
                    'beneficiario_uuid' => $beneficiarioUuid,
                    'fatura_uuid' => null,
                    'lancamento_item_uuid' => ConferenciaSeedHelper::uuid("item|{$numeroDoc}|{$codigo}"),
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
                'lancamento_item_uuid',
                'updated_at',
            ]
        );
    }
}
