<?php

namespace Database\Seeders\Faturamento;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LancamentoSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $docs = ConferenciaSeedHelper::numeroDocs(10);

        $tipos = [
            'SD' => ConferenciaSeedHelper::TIPO_SD,
            'AD' => ConferenciaSeedHelper::TIPO_AD,
            'AD1' => ConferenciaSeedHelper::TIPO_AD1,
            'AD2' => ConferenciaSeedHelper::TIPO_AD2,
        ];

        $rows = [];

        foreach ($docs as $index => $numeroDoc) {
            $i = $index + 1;
            $empresaUuid = $i % 2 === 1 ? ConferenciaSeedHelper::EMPRESA_A : ConferenciaSeedHelper::EMPRESA_B;
            $beneficiarioUuid = $i % 2 === 1 ? ConferenciaSeedHelper::BENEFICIARIO_A : ConferenciaSeedHelper::BENEFICIARIO_B;
            $cnpj = $i % 2 === 1 ? ConferenciaSeedHelper::CNPJ_A : ConferenciaSeedHelper::CNPJ_B;
            $data = $now->copy()->subDays(15 - $i)->toDateString();

            foreach ($tipos as $codigo => $tipoUuid) {
                $isSaldo = $codigo === 'SD';
                $valorBase = $isSaldo ? 1000 + ($i * 15) : 300 + ($i * 5);
                $valorUtilizado = $isSaldo ? $valorBase : round($valorBase * 0.6, 2);
                $saldoResidual = round($valorBase - $valorUtilizado, 2);

                $rows[] = [
                    'uuid' => ConferenciaSeedHelper::uuid("lancamento|{$numeroDoc}|{$codigo}"),
                    'valor' => $valorBase,
                    'data' => $data,
                    'lancamento_beneficiario_status' => $isSaldo ? 'U' : 'P',
                    'lancamento_status' => 'A',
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
                    'transportadora_uuid' => null,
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
