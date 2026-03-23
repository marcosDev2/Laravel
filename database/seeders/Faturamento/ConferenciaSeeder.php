<?php

namespace Database\Seeders\Faturamento;

use Illuminate\Database\Seeder;
use Database\Seeders\Comercial\ProdutoServicosSeeder as ComercialProdutoServicosSeeder;
use Database\Seeders\Crm\EmpresaConferenciaSeeder;
use Database\Seeders\Crm\PessoaConferenciaSeeder;
use Database\Seeders\Crm\PessoaTransportadoraConferenciaSeeder;
use Database\Seeders\Crm\PostoConferenciaSeeder;
use Database\Seeders\Crm\TransportadoraConferenciaSeeder;
use Database\Seeders\Faturamento\OperacoesSeeder;

class ConferenciaSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PessoaConferenciaSeeder::class,
            PessoaTransportadoraConferenciaSeeder::class,
            EmpresaConferenciaSeeder::class,
            PostoConferenciaSeeder::class,
            TransportadoraConferenciaSeeder::class,
            TipoDocumentoSeeder::class,
            ComercialProdutoServicosSeeder::class,
            LancamentoSeeder::class,
            LancamentoItemSeeder::class,
            LancamentoAnexosSeeder::class,
            OperacoesSeeder::class,
        ]);
    }
}
