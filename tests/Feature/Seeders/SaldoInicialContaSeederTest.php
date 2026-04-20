<?php

namespace Tests\Feature\Seeders;

use Database\Seeders\Controladoria\PlanoDeContas\EmpresaPlanoDeContasSeeder;
use Database\Seeders\Controladoria\PlanoDeContas\PlanoDeContasSeeder;
use Database\Seeders\Controladoria\PlanoDeContas\SaldoInicialContaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SaldoInicialContaSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_is_idempotent_and_sets_uuid_pessoa(): void
    {
        $this->seed(PlanoDeContasSeeder::class);
        $this->seed(EmpresaPlanoDeContasSeeder::class);

        $this->seed(SaldoInicialContaSeeder::class);
        $this->seed(SaldoInicialContaSeeder::class);

        $this->assertSame(
            9,
            DB::table('controladoria.saldo_inicial_conta')->count()
        );

        $this->assertSame(
            0,
            DB::table('controladoria.saldo_inicial_conta')->whereNull('uuid_pessoa')->count()
        );
    }
}
