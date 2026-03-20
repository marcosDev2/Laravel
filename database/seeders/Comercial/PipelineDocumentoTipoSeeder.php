<?php

namespace Database\Seeders\Comercial;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PipelineDocumentoTipoSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $tipos = [
            ['seed' => 'contrato-social-alteracao', 'nome' => 'Contrato Social / Alteração', 'somente_transportadora' => false, 'ordem' => 1],
            ['seed' => 'inscricao-estadual', 'nome' => 'Inscrição Estadual', 'somente_transportadora' => false, 'ordem' => 2],
            ['seed' => 'cartao-cnpj', 'nome' => 'Cartão CNPJ', 'somente_transportadora' => false, 'ordem' => 3],
            ['seed' => 'ficha-cadastral', 'nome' => 'Ficha Cadastral', 'somente_transportadora' => false, 'ordem' => 4],
            ['seed' => 'comprovante-endereco', 'nome' => 'Comprovante de Endereço', 'somente_transportadora' => false, 'ordem' => 5],
            ['seed' => 'contrato-analise', 'nome' => 'Contrato de Análise', 'somente_transportadora' => false, 'ordem' => 6],
            ['seed' => 'dre', 'nome' => 'DRE', 'somente_transportadora' => true, 'ordem' => 7],
            ['seed' => 'balanco-patrimonial', 'nome' => 'Balanço Patrimonial', 'somente_transportadora' => true, 'ordem' => 8],
            ['seed' => 'faturamento-ultimos-24-meses', 'nome' => 'Faturamento Últimos 24 meses', 'somente_transportadora' => true, 'ordem' => 9],
            ['seed' => 'sped-ecf', 'nome' => 'SPED ECF', 'somente_transportadora' => true, 'ordem' => 10],
            ['seed' => 'sped-ecd', 'nome' => 'SPED ECD', 'somente_transportadora' => true, 'ordem' => 11],
            ['seed' => 'pgdas', 'nome' => 'PGDAS', 'somente_transportadora' => true, 'ordem' => 12],
            ['seed' => 'modelo-carta-frete', 'nome' => 'Modelo de Carta Frete', 'somente_transportadora' => true, 'ordem' => 13],
        ];

        $payload = array_map(function (array $tipo) use ($now): array {
            return [
                'uuid' => ComercialSeedHelper::uuid('comercial.pipeline_documento_tipo.' . $tipo['seed']),
                'nome' => $tipo['nome'],
                'somente_transportadora' => $tipo['somente_transportadora'],
                'ordem' => $tipo['ordem'],
                'ativo' => true,
                'deleted_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }, $tipos);

        DB::table('comercial.pipeline_documento_tipo')->upsert(
            $payload,
            ['uuid'],
            ['nome', 'somente_transportadora', 'ordem', 'ativo', 'deleted_at', 'updated_at']
        );
    }
}
