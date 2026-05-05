<?php

namespace Database\Seeders\Crm;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PessoaConferenciaSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            [
                'uuid' => 'a50cabf7-ecd6-4afd-81bd-c232026195f7',
                'internacional' => false,
                'ruc' => null,
                'cpf_cnpj' => '37168145000106',
                'pf_pj' => 'PJ',
                'nome' => 'APROMS NET INSTITUICAO DE PAGAMENTO LTDA.',
                'cliente' => true,
                'fornecedor' => true,
                'frota' => false,
                'motorista' => false,
                'transportadora' => false,
                'posto' => false,
                'prospect' => false,
                'socio' => false,
                'empresa' => true,
                'grupo_empresarial_uuid' => '3f39d189-b401-49ab-9d72-8031f4398e6f',
                'classificacao_uuid' => 'd6340cf2-151f-4e2b-9b23-51b604485107',
                'regiao_uuid' => null,
                'ativo' => true,
                'created_at' => '2026-02-10 07:26:29',
                'updated_at' => '2026-02-10 10:59:52',
                'deleted_at' => null,
            ],
            [
                'uuid' => '093cbadf-2b28-44ea-a202-44b97e8ba4bb',
                'internacional' => false,
                'ruc' => null,
                'cpf_cnpj' => '04369329000185',
                'pf_pj' => 'PJ',
                'nome' => 'ASSOCIACAO DOS POSTOS DE COMBUSTIVEIS RODOVIARIOS DE MATO GROSSO DO SUL',
                'cliente' => true,
                'fornecedor' => true,
                'frota' => false,
                'motorista' => false,
                'transportadora' => false,
                'posto' => false,
                'prospect' => false,
                'socio' => false,
                'empresa' => true,
                'grupo_empresarial_uuid' => '3f39d189-b401-49ab-9d72-8031f4398e6f',
                'classificacao_uuid' => 'd6340cf2-151f-4e2b-9b23-51b604485107',
                'regiao_uuid' => null,
                'ativo' => true,
                'created_at' => '2026-02-10 07:20:59',
                'updated_at' => '2026-02-10 11:01:18',
                'deleted_at' => null,
            ],
            [
                'uuid' => '4ee4e1d0-1338-445a-a824-df56d4ff7c91',
                'internacional' => false,
                'ruc' => null,
                'cpf_cnpj' => '15210051000115',
                'pf_pj' => 'PJ',
                'nome' => 'AGS CONSULTORIA LTDA',
                'cliente' => false,
                'fornecedor' => true,
                'frota' => false,
                'motorista' => false,
                'transportadora' => false,
                'posto' => false,
                'prospect' => false,
                'socio' => false,
                'empresa' => false,
                'grupo_empresarial_uuid' => null,
                'classificacao_uuid' => 'd422e399-167e-4855-a5b0-0fca77232698',
                'regiao_uuid' => null,
                'ativo' => true,
                'created_at' => '2026-02-10 10:41:28',
                'updated_at' => '2026-02-10 10:45:05',
                'deleted_at' => null,
            ],
            [
                'uuid' => '27d291d9-63f7-4687-b51f-82aa7cb5ba8e',
                'internacional' => false,
                'ruc' => null,
                'cpf_cnpj' => '82656703549',
                'pf_pj' => 'PF',
                'nome' => 'GEORGE LUIZ OLIVEIRA DA SILVA',
                'cliente' => false,
                'fornecedor' => true,
                'frota' => false,
                'motorista' => false,
                'transportadora' => false,
                'posto' => false,
                'prospect' => false,
                'socio' => true,
                'empresa' => false,
                'grupo_empresarial_uuid' => null,
                'classificacao_uuid' => 'd80af632-16ae-45c4-8d9c-db2ef655f793',
                'regiao_uuid' => null,
                'ativo' => true,
                'created_at' => '2026-02-10 11:02:52',
                'updated_at' => '2026-02-10 11:04:03',
                'deleted_at' => null,
            ],
            [
                'uuid' => 'c0f280c1-f0cd-4c33-8967-d54f21cc7947',
                'internacional' => false,
                'ruc' => null,
                'cpf_cnpj' => '05037623000152',
                'pf_pj' => 'PJ',
                'nome' => 'AUTO POSTO TIO SAM LTDA',
                'cliente' => true,
                'fornecedor' => true,
                'frota' => false,
                'motorista' => false,
                'transportadora' => false,
                'posto' => true,
                'prospect' => false,
                'socio' => false,
                'empresa' => false,
                'grupo_empresarial_uuid' => null,
                'classificacao_uuid' => '314ae5bf-8b68-444f-a141-bd050e1975ca',
                'regiao_uuid' => null,
                'ativo' => true,
                'created_at' => '2026-02-11 10:26:51',
                'updated_at' => '2026-02-11 10:57:10',
                'deleted_at' => null,
            ],
            [
                'uuid' => '9257d08e-ead1-4b60-ad81-4baa1afda9a8',
                'internacional' => false,
                'ruc' => null,
                'cpf_cnpj' => '11111111000191',
                'pf_pj' => 'PJ',
                'nome' => 'POSTO NOVO A LTDA',
                'cliente' => true,
                'fornecedor' => true,
                'frota' => false,
                'motorista' => false,
                'transportadora' => false,
                'posto' => true,
                'prospect' => false,
                'socio' => false,
                'empresa' => false,
                'grupo_empresarial_uuid' => null,
                'classificacao_uuid' => null,
                'regiao_uuid' => null,
                'ativo' => true,
                'created_at' => '2026-02-12 09:10:00',
                'updated_at' => '2026-02-12 09:10:00',
                'deleted_at' => null,
            ],
            [
                'uuid' => '662e82c3-bf42-412b-8db2-3df2bcc168ac',
                'internacional' => false,
                'ruc' => null,
                'cpf_cnpj' => '22222222000182',
                'pf_pj' => 'PJ',
                'nome' => 'POSTO NOVO B LTDA',
                'cliente' => true,
                'fornecedor' => true,
                'frota' => false,
                'motorista' => false,
                'transportadora' => false,
                'posto' => true,
                'prospect' => false,
                'socio' => false,
                'empresa' => false,
                'grupo_empresarial_uuid' => null,
                'classificacao_uuid' => null,
                'regiao_uuid' => null,
                'ativo' => true,
                'created_at' => '2026-02-12 09:15:00',
                'updated_at' => '2026-02-12 09:15:00',
                'deleted_at' => null,
            ],
        ];

        $this->releaseCpfCnpjConflicts($rows);

        DB::table('crm.pessoa')->upsert(
            $rows,
            ['uuid'],
            [
                'internacional',
                'ruc',
                'cpf_cnpj',
                'pf_pj',
                'nome',
                'cliente',
                'fornecedor',
                'frota',
                'motorista',
                'transportadora',
                'posto',
                'prospect',
                'socio',
                'empresa',
                'grupo_empresarial_uuid',
                'classificacao_uuid',
                'regiao_uuid',
                'ativo',
                'created_at',
                'updated_at',
                'deleted_at',
            ]
        );
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function releaseCpfCnpjConflicts(array $rows): void
    {
        foreach ($rows as $row) {
            $existing = DB::table('crm.pessoa')
                ->where('cpf_cnpj', $row['cpf_cnpj'])
                ->where('uuid', '<>', $row['uuid'])
                ->first(['uuid']);

            if (! $existing) {
                continue;
            }

            DB::table('crm.pessoa')
                ->where('uuid', $existing->uuid)
                ->update([
                    'cpf_cnpj' => $this->legacyCpfCnpj($row['cpf_cnpj'], $existing->uuid),
                    'updated_at' => now(),
                ]);
        }
    }

    private function legacyCpfCnpj(string $cpfCnpj, string $uuid): string
    {
        return substr($cpfCnpj . '-' . str_replace('-', '', $uuid), 0, 20);
    }
}
