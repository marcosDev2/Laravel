<?php

namespace  Database\Seeders\Pessoa;

use App\Models\Pessoa\Classificacao;
use Illuminate\Database\Seeder;

class ClassificacaoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Classificacao::factory()->count(200)->create();
    }
}
