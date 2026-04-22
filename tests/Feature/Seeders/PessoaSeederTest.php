<?php

namespace Tests\Feature\Seeders;

use Database\Seeders\Crm\PessoaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PessoaSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_fixed_person_record_is_idempotent(): void
    {
        $this->seed(PessoaSeeder::class);
        $this->seed(PessoaSeeder::class);

        $this->assertSame(
            1,
            DB::table('crm.pessoa')
                ->where('uuid', 'a4e7b7c4-9a4a-4a7f-8c3a-1b7b3b7a2b9d')
                ->count()
        );
    }
}
