<?php

namespace  Database\Seeders\Pessoa;

use Illuminate\Database\Seeder;
use App\Models\Pessoa\GrupoEmpresarial;

class GrupoEmpresarialSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        GrupoEmpresarial::factory()->count(150)->create();
    }
}
