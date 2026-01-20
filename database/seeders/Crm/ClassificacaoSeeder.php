<?php

namespace Database\Seeders\Crm;

use App\Models\Crm\Classificacao;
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
