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

        $tipos = [
            'SD' => ConferenciaSeedHelper::TIPO_SD,
            'AD' => ConferenciaSeedHelper::TIPO_AD,
            'AD1' => ConferenciaSeedHelper::TIPO_AD1,
            'AD2' => ConferenciaSeedHelper::TIPO_AD2,
        ];

        $rows = [];
        $produtos = ConferenciaSeedHelper::produtos();
        $transportadoras = ConferenciaSeedHelper::transportadoras();

        foreach ($docs as $index => $numeroDoc) {
            $i = $index + 1;
            $empresaUuid = $i % 2 === 1 ? ConferenciaSeedHelper::EMPRESA_A : ConferenciaSeedHelper::EMPRESA_B;
            $beneficiarioUuid = $i % 2 === 1 ? ConferenciaSeedHelper::BENEFICIARIO_A : ConferenciaSeedHelper::BENEFICIARIO_B;
            $cnpj = $i % 2 === 1 ? ConferenciaSeedHelper::CNPJ_A : ConferenciaSeedHelper::CNPJ_B;
            $transportadoraUuid = $transportadoras[$index % count($transportadoras)];
            $produtoUuid = $produtos[$index % count($produtos)];
            $data = $now->copy()->subDays(15 - $i)->toDateString();

            foreach ($tipos as $codigo => $tipoUuid) {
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
                $saldoResidual = round($valorBase - $valorUtilizado, 2);

                $rows[] = [
                    'uuid' => ConferenciaSeedHelper::uuid("lancamento|{$numeroDoc}|{$codigo}"),
                    'valor' => $valorBase,
                    'data' => $data,
                    'lancamento_beneficiario_status' => $isPartialAdiantamento ? 'P' : 'U',
                    'lancamento_status' => 'L',
                    'saldo_residual' => $saldoResidual,
                    'conferido' => true,
                    'valor_taxa_posto_transp' => $isSaldo ? 0 : 5.00,
                    'valor_taxa_transportadora' => $isSaldo ? 0 : 2.50,
                    'cnpj_cpf_beneficiario' => $cnpj,
                    'token' => "{$numeroDoc}-{$codigo}",
                    'motivo_reprovacao_uuid' => null,
                    'tipo_documento_uuid' => $tipoUuid,
                    'complemento_uuid' => null,
                    'empresa_uuid' => $empresaUuid,
                    'transportadora_uuid' => $transportadoraUuid,
                    'faturado_transportadora' => false,
                    'fatura_transportadora_uuid' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        DB::table('faturamento.lancamento')->upsert(
            $rows,
            ['uuid'],
            [
                'valor',
                'data',
                'lancamento_beneficiario_status',
                'lancamento_status',
                'saldo_residual',
                'conferido',
                'valor_taxa_posto_transp',
                'valor_taxa_transportadora',
                'cnpj_cpf_beneficiario',
                'token',
                'motivo_reprovacao_uuid',
                'tipo_documento_uuid',
                'complemento_uuid',
                'empresa_uuid',
                'transportadora_uuid',
                'faturado_transportadora',
                'fatura_transportadora_uuid',
                'updated_at',
            ]
        );
    }
}
