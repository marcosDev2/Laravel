<?php

namespace  Database\Seeders\Pessoa;

use App\Models\Pessoa\Pessoa;
use Illuminate\Database\Seeder;

class PessoaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Pessoas Físicas - Clientes
        Pessoa::factory()
            ->count(50)
            ->pessoaFisica()
            ->cliente()
            ->create();

        // Pessoas Jurídicas - Clientes
        Pessoa::factory()
            ->count(30)
            ->pessoaJuridica()
            ->cliente()
            ->create();

        // Fornecedores
        Pessoa::factory()
            ->count(40)
            ->pessoaJuridica()
            ->fornecedor()
            ->create();

        // Motoristas
        Pessoa::factory()
            ->count(25)
            ->pessoaFisica()
            ->motorista()
            ->create();

        // Transportadoras
        Pessoa::factory()
            ->count(15)
            ->pessoaJuridica()
            ->transportadora()
            ->create();

        // Postos
        Pessoa::factory()
            ->count(20)
            ->pessoaJuridica()
            ->posto()
            ->create();

        // Pessoas Internacionais
        Pessoa::factory()
            ->count(10)
            ->internacional()
            ->create();

        // Pessoas mistas (diversos tipos)
        Pessoa::factory()
            ->count(50)
            ->create();
    }
}
