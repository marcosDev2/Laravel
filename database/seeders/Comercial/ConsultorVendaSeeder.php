<?php

namespace Database\Seeders\Comercial;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ConsultorVendaSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $rows = [
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.consultor_venda.marcos-silva'),
                'nome' => 'MARCOS SILVA',
                'ativo' => true,
                'telefone' => '65999990001',
                'email' => 'marcos.silva@example.com',
                'deleted_at' => null,
            ],
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.consultor_venda.larissa-souza'),
                'nome' => 'LARISSA SOUZA',
                'ativo' => true,
                'telefone' => '65999990002',
                'email' => 'larissa.souza@example.com',
                'deleted_at' => null,
            ],
        ];

        $rows = array_map(static function (array $row) use ($now): array {
            return array_merge($row, [
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }, $rows);

        DB::table('comercial.consultor_venda')->upsert(
            $rows,
            ['uuid'],
            ['nome', 'ativo', 'telefone', 'email', 'deleted_at', 'updated_at']
        );
    }
}
