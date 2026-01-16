<?php

namespace  Database\Seeders\Pessoa;

use Illuminate\Database\Seeder;
use App\Models\Pessoa\Tms;

class TmsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Tms::factory()->count(150)->create();
    }
}
