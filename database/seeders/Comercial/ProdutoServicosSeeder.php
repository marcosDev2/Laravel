<?php

namespace Database\Seeders\Comercial;

use Database\Seeders\Faturamento\ConferenciaSeedHelper;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProdutoServicosSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $empresaPessoaUuid = $this->resolveEmpresaPessoaUuid();

        $rows = [
            [
                'uuid' => '4bb65ad7-3beb-4b78-986c-8ee2d8d7018f',
                'nome' => 'CIOT',
                'codigo' => 'CIOT',
                'ativo' => true,
                'empresa_uuid' => $empresaPessoaUuid,
                'categoria_produto_servicos_uuid' => null,
                'deleted_at' => null,
            ],
            [
                'uuid' => 'fec992f7-42a8-479e-9d5c-d3a20009baa3',
                'nome' => 'FRETE DIGITAL',
                'codigo' => 'FRETE',
                'ativo' => true,
                'empresa_uuid' => $empresaPessoaUuid,
                'categoria_produto_servicos_uuid' => null,
                'deleted_at' => null,
            ],
            [
                'uuid' => '44dbc15c-819a-4427-ac7c-c90fb652119e',
                'nome' => 'DOCUMENTO DE FRETE',
                'codigo' => 'FRETE',
                'ativo' => true,
                'empresa_uuid' => $empresaPessoaUuid,
                'categoria_produto_servicos_uuid' => null,
                'deleted_at' => null,
            ],
        ];

        $rows = array_map(function (array $row) use ($now) {
            return array_merge($row, [
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }, $rows);

        DB::table('comercial.produto_servicos')->upsert(
            $rows,
            ['uuid'],
            [
                'nome',
                'codigo',
                'ativo',
                'empresa_uuid',
                'categoria_produto_servicos_uuid',
                'deleted_at',
                'updated_at',
            ]
        );
    }

    private function resolveEmpresaPessoaUuid(): string
    {
        $preferredEmpresaUuids = [
            'a4e7b7c4-9a4a-4a7f-8c3a-1b7b3b7a2b9f',
            ConferenciaSeedHelper::EMPRESA_A,
        ];

        foreach ($preferredEmpresaUuids as $empresaUuid) {
            $pessoaUuid = DB::table('crm.empresa')
                ->where('uuid', $empresaUuid)
                ->value('pessoa_uuid');

            if ($pessoaUuid) {
                return $pessoaUuid;
            }
        }

        $fallbackPessoaUuid = DB::table('crm.empresa')
            ->orderBy('created_at')
            ->value('pessoa_uuid');

        if ($fallbackPessoaUuid) {
            return $fallbackPessoaUuid;
        }

        throw new \RuntimeException('Nenhuma empresa disponível para seed de comercial.produto_servicos.');
    }
}
