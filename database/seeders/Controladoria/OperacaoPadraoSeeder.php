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
            ['descricao' => 'Operação padrão - combustível', 'precisa_fluxo' => true],
            ['descricao' => 'Operação padrão - manutenção de frota', 'precisa_fluxo' => false],
            ['descricao' => 'Operação padrão - contas administrativas', 'precisa_fluxo' => false],
            ['descricao' => 'Operação padrão - recebimento cartão', 'precisa_fluxo' => true],
        ];

        foreach ($items as $item) {
            OperacaoPadrao::query()->firstOrCreate(
                ['descricao' => $item['descricao']],
                [
                    'uuid' => (string) Str::uuid(),
                    'precisa_fluxo' => $item['precisa_fluxo'],
                    'ativo' => true,
                ]
            );
        }
    }
}
