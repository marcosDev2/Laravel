<?php

namespace Database\Seeders\Crm;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EmpresaConferenciaSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            [
                'pessoa_uuid' => 'a50cabf7-ecd6-4afd-81bd-c232026195f7',
                'uuid' => '7f45edf1-8d21-4603-9ab6-0a181780fe7e',
                'ativo' => true,
                'created_at' => '2026-02-10 07:26:29',
                'updated_at' => '2026-02-10 10:59:52',
                'deleted_at' => null,
            ],
            [
                'pessoa_uuid' => '093cbadf-2b28-44ea-a202-44b97e8ba4bb',
                'uuid' => '4d15719d-089c-474f-9c5a-6de7e704d504',
                'ativo' => true,
                'created_at' => '2026-02-10 10:48:14',
                'updated_at' => '2026-02-10 11:01:18',
                'deleted_at' => null,
            ],
        ];

        DB::table('crm.empresa')->upsert(
            $rows,
            ['uuid'],
            ['pessoa_uuid', 'ativo', 'created_at', 'updated_at', 'deleted_at']
        );
    }
}
