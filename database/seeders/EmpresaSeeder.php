<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EmpresaSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['pessoa_id' => 1, 'uuid' => '11111111-1111-1111-1111-111111111111', 'ativo' => true, 'deleted_at' => null],
            ['pessoa_id' => 2, 'uuid' => '22222222-2222-2222-2222-222222222222', 'ativo' => true, 'deleted_at' => null],
            ['pessoa_id' => 3, 'uuid' => '33333333-3333-3333-3333-333333333333', 'ativo' => false, 'deleted_at' => null],
            ['pessoa_id' => 4, 'uuid' => '44444444-4444-4444-4444-444444444444', 'ativo' => true, 'deleted_at' => null],
        ];

        // upsert por pessoa_id (UNIQUE)
        DB::table('pessoa.empresa')->upsert(
            array_map(fn($r) => $r + ['created_at' => now(), 'updated_at' => now()], $rows),
            ['pessoa_id'],
            ['uuid', 'ativo', 'deleted_at', 'updated_at']
        );
    }
}
