<?php

namespace Database\Seeders\Crm;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TransportadoraConferenciaSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            [
                'pessoa_uuid' => 'b012ddcc-14c1-4e05-b1ca-1d9d5721f768',
                'uuid' => '2cda1736-2789-4268-b7c0-ec1dd2394e28',
                'tms_uuid' => 'b7049992-007c-41ca-998f-cfbbe1065a69',
                'rntrc' => '012751170',
                'separar_fatura' => false,
                'enviar_protocolo' => false,
                'created_at' => '2026-02-11 10:37:08',
                'updated_at' => '2026-02-11 10:54:10',
                'tipo_validacao_link' => true,
                'tipo_validacao_telefone' => false,
                'tipo_validacao_email' => false,
                'validacao_link' => 'https://websaf.intersite.com.br:8182/emonitorws/valida/cf/',
                'validacao_telefone' => null,
                'validacao_email' => null,
            ],
            [
                'pessoa_uuid' => 'e239f90d-8cec-4ad1-97e6-c02df0de3275',
                'uuid' => '3adb9a9b-84a6-4973-9ad0-41b7426356ee',
                'tms_uuid' => null,
                'rntrc' => '999000111',
                'separar_fatura' => false,
                'enviar_protocolo' => false,
                'created_at' => '2026-02-12 09:20:00',
                'updated_at' => '2026-02-12 09:20:00',
                'tipo_validacao_link' => false,
                'tipo_validacao_telefone' => false,
                'tipo_validacao_email' => false,
                'validacao_link' => null,
                'validacao_telefone' => null,
                'validacao_email' => null,
            ],
            [
                'pessoa_uuid' => 'c554a3d2-ac43-48fe-9c80-d720525a23eb',
                'uuid' => '19018557-b711-452f-8903-2449c413701d',
                'tms_uuid' => null,
                'rntrc' => '888000222',
                'separar_fatura' => false,
                'enviar_protocolo' => false,
                'created_at' => '2026-02-12 09:25:00',
                'updated_at' => '2026-02-12 09:25:00',
                'tipo_validacao_link' => false,
                'tipo_validacao_telefone' => false,
                'tipo_validacao_email' => false,
                'validacao_link' => null,
                'validacao_telefone' => null,
                'validacao_email' => null,
            ],
            [
                'pessoa_uuid' => 'aec67630-3226-4def-b579-a3fd754398a9',
                'uuid' => '253024b0-ae3a-4bcf-b258-361d23173904',
                'tms_uuid' => null,
                'rntrc' => '777000333',
                'separar_fatura' => false,
                'enviar_protocolo' => false,
                'created_at' => '2026-02-12 09:30:00',
                'updated_at' => '2026-02-12 09:30:00',
                'tipo_validacao_link' => false,
                'tipo_validacao_telefone' => false,
                'tipo_validacao_email' => false,
                'validacao_link' => null,
                'validacao_telefone' => null,
                'validacao_email' => null,
            ],
            [
                'pessoa_uuid' => '4304e3fb-7ea9-470e-9552-7ffaea2775b9',
                'uuid' => '1c3afcd5-a4ab-4dab-8486-a84be09ffeee',
                'tms_uuid' => null,
                'rntrc' => '666000444',
                'separar_fatura' => false,
                'enviar_protocolo' => false,
                'created_at' => '2026-02-12 09:35:00',
                'updated_at' => '2026-02-12 09:35:00',
                'tipo_validacao_link' => false,
                'tipo_validacao_telefone' => false,
                'tipo_validacao_email' => false,
                'validacao_link' => null,
                'validacao_telefone' => null,
                'validacao_email' => null,
            ],
        ];

        DB::table('crm.transportadora')->upsert(
            $rows,
            ['pessoa_uuid'],
            [
                'uuid',
                'tms_uuid',
                'rntrc',
                'separar_fatura',
                'enviar_protocolo',
                'created_at',
                'updated_at',
                'tipo_validacao_link',
                'tipo_validacao_telefone',
                'tipo_validacao_email',
                'validacao_link',
                'validacao_telefone',
                'validacao_email',
            ]
        );
    }
}
