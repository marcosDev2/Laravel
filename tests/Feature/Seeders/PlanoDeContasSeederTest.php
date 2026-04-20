<?php

namespace Tests\Feature\Seeders;

use Database\Seeders\Controladoria\PlanoDeContas\PlanoDeContasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PlanoDeContasSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_is_idempotent_and_preserves_fixed_uuid(): void
    {
        $this->seed(PlanoDeContasSeeder::class);
        $firstUuid = DB::table('controladoria.plano_de_contas')
            ->where('indice', '1.1.1')
            ->value('uuid');

        $this->seed(PlanoDeContasSeeder::class);

        $this->assertSame(
            9,
            DB::table('controladoria.plano_de_contas')->count()
        );

        $this->assertSame(
            $firstUuid,
            DB::table('controladoria.plano_de_contas')
                ->where('indice', '1.1.1')
                ->value('uuid')
        );
    }
}
