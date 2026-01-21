<?php

namespace Database\Seeders\Crm;

use Illuminate\Database\Seeder;
use App\Models\Crm\GrupoEmpresarial;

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
