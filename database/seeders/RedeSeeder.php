<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;

class RedeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = Carbon::now();

        DB::table('pessoa.rede')->insert([
            [
                'uuid' => Str::uuid(),
                'nome' => 'Rede Alpha',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => Str::uuid(),
                'nome' => 'Rede Beta',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => Str::uuid(),
                'nome' => 'Rede Gamma',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }
}
