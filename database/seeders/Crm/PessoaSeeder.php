<?php

namespace Database\Seeders\Crm;

use App\Models\Crm\Pessoa;
use Illuminate\Database\Seeder;

class PessoaSeeder extends Seeder
{
    public function run(): void
    {
        Pessoa::query()->updateOrCreate(
            ['uuid' => 'a4e7b7c4-9a4a-4a7f-8c3a-1b7b3b7a2b9d'],
            [
                'nome' => 'Pessoa de Teste',
                'pf_pj' => 'PF',
                'cpf_cnpj' => '11122233344',
            ]
        );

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

        // Pessoas genéricas (mistas)
        Pessoa::factory()
            ->count(50)
            ->create();
    }
}
