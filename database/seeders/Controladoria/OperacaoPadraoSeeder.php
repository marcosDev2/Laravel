<?php

namespace Database\Seeders\Controladoria;

use App\Models\Controladoria\OperacaoPadrao;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class OperacaoPadraoSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'descricao' => 'ADIANTAMENTO DE CLIENTE',
                'precisa_fluxo' => true,
                'uuid' => '051b1b89-56a8-4e62-937e-2195e4ce874e',
            ],
            [
                'descricao' => 'ADIANTAMENTO DE FORNECEDOR',
                'precisa_fluxo' => true,
                'uuid' => '35150aca-4348-47ac-867c-273f2c1362fd',
            ],
        ];

        foreach ($items as $item) {
            OperacaoPadrao::query()->firstOrCreate(
                ['descricao' => $item['descricao']],
                [
                    'uuid' => $item['uuid'] ?? (string) Str::uuid(),
                    'precisa_fluxo' => $item['precisa_fluxo'],
                    'ativo' => true,
                ]
            );
        }
    }
}
