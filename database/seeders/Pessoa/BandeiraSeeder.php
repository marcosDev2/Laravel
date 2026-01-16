<?php

namespace  Database\Seeders\Pessoa;

use App\Models\Pessoa\Bandeira;
use Illuminate\Database\Seeder;

class BandeiraSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Bandeira::factory()->count(150)->create();
    }
}
