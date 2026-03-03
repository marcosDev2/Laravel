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
            [
                'pessoa_uuid' => 'e239f90d-8cec-4ad1-97e6-c02df0de3275',
                'uuid' => '3adb9a9b-84a6-4973-9ad0-41b7426356ee',
                'ativo' => true,
                'created_at' => '2026-02-12 09:20:00',
                'updated_at' => '2026-02-12 09:20:00',
                'deleted_at' => null,
            ],
            [
                'pessoa_uuid' => 'c554a3d2-ac43-48fe-9c80-d720525a23eb',
                'uuid' => '19018557-b711-452f-8903-2449c413701d',
                'ativo' => true,
                'created_at' => '2026-02-12 09:25:00',
                'updated_at' => '2026-02-12 09:25:00',
                'deleted_at' => null,
            ],
            [
                'pessoa_uuid' => 'aec67630-3226-4def-b579-a3fd754398a9',
                'uuid' => '63bb427f-1ec6-4d28-82f4-2806452b2d23',
                'ativo' => true,
                'created_at' => '2026-02-12 09:30:00',
                'updated_at' => '2026-02-12 09:30:00',
                'deleted_at' => null,
            ],
            [
                'pessoa_uuid' => '4304e3fb-7ea9-470e-9552-7ffaea2775b9',
                'uuid' => 'dc2260d6-30ed-41a0-9095-d3348fa9bdd3',
                'ativo' => true,
                'created_at' => '2026-02-12 09:35:00',
                'updated_at' => '2026-02-12 09:35:00',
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
