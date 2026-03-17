<?php

namespace Database\Seeders\Faturamento;

use Database\Seeders\Comercial\ProdutoServicosSeeder as ComercialProdutoServicosSeeder;
use Illuminate\Database\Seeder;

class ProdutoServicosSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ComercialProdutoServicosSeeder::class);
    }
}
