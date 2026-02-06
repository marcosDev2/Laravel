<?php

namespace Database\Seeders\Crm;

use App\Models\Crm\EnquadramentoFiscal;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class EnquadramentoFiscalSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $enquadramentos = [
            'Simples Nacional',
            'Lucro Presumido',
            'Lucro Real',
            'MEI - Microempreendedor Individual',
            'Lucro Arbitrado',
            'Imune',
            'Isento',
        ];

        foreach ($enquadramentos as $nome) {
            EnquadramentoFiscal::query()->firstOrCreate(
                ['nome' => $nome],
                [
                    'uuid' => Str::uuid(),
                    'ativo' => true,
                ]
            );
        }
    }
}
