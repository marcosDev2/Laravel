<?php

namespace Database\Seeders\Comercial;

use Illuminate\Database\Seeder;

class ComercialSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ProdutoServicosSeeder::class,
            PlanoPagamentoSeeder::class,
            ConsultorVendaSeeder::class,
            CanalOrigemSeeder::class,
            TipoFaturamentoSeeder::class,
            PipelineDocumentoTipoSeeder::class,
            PipelineSeeder::class,
        ]);
    }
}
