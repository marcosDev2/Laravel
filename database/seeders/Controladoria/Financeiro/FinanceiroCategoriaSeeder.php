<?php

namespace Database\Seeders\Controladoria\Financeiro;

use App\Models\Controladoria\TabelaDeApoio\FinanceiroCategoria;
use Illuminate\Database\Seeder;

class FinanceiroCategoriaSeeder extends Seeder
{
    public function run(): void
    {
        FinanceiroCategoria::factory()->create([
            'uuid' => 'a4e7b7c4-9a4a-4a7f-8c3a-1b7b3b7a2b9a',
            'descricao' => 'Categoria de Teste',
            'tipo' => 1
        ]);

        FinanceiroCategoria::factory(10)->create();
    }
}
