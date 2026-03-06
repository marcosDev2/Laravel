<?php

namespace Database\Seeders\Crm;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PostoConferenciaSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            [
                'pessoa_uuid' => 'c0f280c1-f0cd-4c33-8967-d54f21cc7947',
                'uuid' => '002f03b7-1a88-4b23-90cd-4c36b2398445',
                'rede_uuid' => '3f34ef6d-3053-4093-ab7a-016e11820a7e',
                'bandeira_uuid' => '225fa301-f315-4493-a2a5-5c924eca97f3',
                'created_at' => '2026-02-11 10:26:51',
                'updated_at' => '2026-02-11 11:03:28',
            ],
            [
                'pessoa_uuid' => '9257d08e-ead1-4b60-ad81-4baa1afda9a8',
                'uuid' => '69157d7e-15ef-4bf9-9d11-45963776062b',
                'rede_uuid' => null,
                'bandeira_uuid' => null,
                'created_at' => '2026-02-12 09:10:00',
                'updated_at' => '2026-02-12 09:10:00',
            ],
            [
                'pessoa_uuid' => '662e82c3-bf42-412b-8db2-3df2bcc168ac',
                'uuid' => 'bb6e5624-e6cb-4b0c-b370-24435e4cad90',
                'rede_uuid' => null,
                'bandeira_uuid' => null,
                'created_at' => '2026-02-12 09:15:00',
                'updated_at' => '2026-02-12 09:15:00',
            ],
        ];

        DB::table('crm.posto')->upsert(
            $rows,
            ['pessoa_uuid'],
            ['uuid', 'rede_uuid', 'bandeira_uuid', 'created_at', 'updated_at']
        );
    }
}
