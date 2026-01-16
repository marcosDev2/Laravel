<?php

namespace  Database\Seeders\Pessoa;

use App\Models\Pessoa\Rede;
use Illuminate\Database\Seeder;

class RedeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
       public function run(): void
    {
        Rede::factory()->count(75)->create();
    }
}
