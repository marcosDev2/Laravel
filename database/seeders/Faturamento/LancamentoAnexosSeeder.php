<?php

namespace Database\Seeders\Faturamento;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LancamentoAnexosSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $docs = ConferenciaSeedHelper::numeroDocs(20);
        $rows = [];

        foreach ($docs as $index => $numeroDoc) {
            $i = $index + 1;
            $cnpj = $i % 2 === 1 ? ConferenciaSeedHelper::CNPJ_A : ConferenciaSeedHelper::CNPJ_B;
            $dataAnexo = $now->copy()->subDays(15 - $i);

            for ($seq = 1; $seq <= 3; $seq++) {
                $rows[] = [
                    'uuid' => ConferenciaSeedHelper::uuid("anexo|{$numeroDoc}|{$seq}"),
                    'parcelamento_serial' => $numeroDoc,
                    'data_anexo' => $dataAnexo->toDateString(),
                    'usuario_anexo' => 'seed@aproms',
                    'anexo' => sprintf(
                        '%d_%s_%s_%s_%s.jpg',
                        $seq,
                        $cnpj,
                        $numeroDoc,
                        $dataAnexo->format('Y-m-d'),
                        $dataAnexo->format('H-i-s')
                    ),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        DB::table('faturamento.lancamento_anexos')->upsert(
            $rows,
            ['uuid'],
            [
                'parcelamento_serial',
                'data_anexo',
                'usuario_anexo',
                'anexo',
                'updated_at',
            ]
        );
    }
}
