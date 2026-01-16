<?php

namespace  Database\Seeders\Pessoa;

use Illuminate\Database\Seeder;
use App\Models\Pessoa\QualificacaoSocio;

class QualificacaoSocioSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        QualificacaoSocio::factory()->count(150)->create();
    }
}
