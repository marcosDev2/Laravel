<?php

namespace Database\Seeders;

use App\Models\User;
use Database\Seeders\Controladoria\OperacaoPadraoSeeder;
use Database\Seeders\Controladoria\PlanoDeContas\EmpresaPlanoDeContasSeeder;
use Database\Seeders\Controladoria\PlanoDeContas\HistoricoSeeder;
use Database\Seeders\Controladoria\PlanoDeContas\PlanoDeContasSeeder;
use Database\Seeders\Controladoria\PlanoDeContas\SaldoInicialContaSeeder;
use Database\Seeders\Pessoa\BancoSeeder;
use Database\Seeders\Pessoa\BandeiraSeeder;
use Database\Seeders\Pessoa\ClassificacaoSeeder;
use Database\Seeders\Pessoa\EmpresaSeeder;
use Database\Seeders\Pessoa\GrupoEmpresarialSeeder;
use Database\Seeders\Pessoa\PessoaSeeder;
use Database\Seeders\Pessoa\QualificacaoSocioSeeder;
use Database\Seeders\Pessoa\RedeSeeder;
use Database\Seeders\Pessoa\RegiaoSeeder;
use Database\Seeders\Pessoa\TmsSeeder;
use Hash;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => Hash::make('12345678'),
            ]
        );

        $this->call([
                // Lookups básicos (sem dependências)
                // BancoSeeder::class,
            RegiaoSeeder::class,
            BandeiraSeeder::class,
            ClassificacaoSeeder::class,
            RedeSeeder::class,
            QualificacaoSocioSeeder::class,
            GrupoEmpresarialSeeder::class,
            TmsSeeder::class,

                // Pessoas (depende de lookups)
            PessoaSeeder::class,

                // Empresas e Controladoria
            EmpresaSeeder::class,
            PlanoDeContasSeeder::class,
            EmpresaPlanoDeContasSeeder::class,
            SaldoInicialContaSeeder::class,
            HistoricoSeeder::class,
            CentroDeCustoSeeder::class,
            OperacaoPadraoSeeder::class,
        ]);
    }
}
