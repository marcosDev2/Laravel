<?php

namespace Database\Seeders\Controladoria\PlanoDeContas;

use App\Models\Controladoria\PlanoDeContas;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PlanoDeContasSeeder extends Seeder
{
    public function run(): void
    {
        $planos = [
            // indice, descricao, natureza, sintetica, fluxo, bancaria, ativo
            ['1', 'Ativo', 1, true, false, false, true],
            ['1.1', 'Ativo Circulante', 1, true, false, false, true],
            ['1.1.1', 'Caixa', 1, false, true, true, true],
            ['1.1.2', 'Bancos', 1, true, true, true, true],
            ['1.1.2.1', 'Banco do Brasil', 1, false, true, true, true],
            ['2', 'Passivo', 2, true, false, false, true],
            ['2.1', 'Passivo Circulante', 2, true, false, false, true],
            ['4', 'Patrimônio Líquido', 4, true, false, false, true],
            ['4.1', 'Capital Social', 4, false, false, false, true],
        ];

        foreach ($planos as [$indice, $descricao, $natureza, $sint, $fluxo, $banc, $ativo]) {
            $uuid = $indice === '1.1.1' ? 'a4e7b7c4-9a4a-4a7f-8c3a-1b7b3b7a2b99' : (string) Str::uuid();
            $plano = PlanoDeContas::query()->firstOrNew(['indice' => $indice]);

            if (! $plano->exists) {
                $plano->uuid = $uuid;
            }

            $plano->fill([
                'descricao' => $descricao,
                'natureza_da_conta' => $natureza,
                'conta_sintetica' => $sint,
                'conta_fluxo' => $fluxo,
                'conta_bancaria' => $banc,
                'ativo' => $ativo,
            ]);

            $plano->save();
        }
    }
}
