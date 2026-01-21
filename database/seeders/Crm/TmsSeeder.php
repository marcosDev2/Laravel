<?php

namespace Database\Seeders\Crm;

use Illuminate\Database\Seeder;
use App\Models\Crm\Tms;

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
