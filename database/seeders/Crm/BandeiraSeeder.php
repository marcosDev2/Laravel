<?php

namespace Database\Seeders\Crm;

use App\Models\Crm\Bandeira;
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
