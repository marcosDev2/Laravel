<?php

namespace Database\Seeders\Comercial;

use Database\Seeders\Faturamento\ConferenciaSeedHelper;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PipelineSeeder extends Seeder
{
    public function run(): void
    {
        $usuarioUuid = ComercialSeedHelper::resolveUsuarioUuid();
        $pessoas = ComercialSeedHelper::resolveEligiblePessoaUuids(3);
        $now = now();

        $pipelineProspeccaoUuid = ComercialSeedHelper::uuid('comercial.pipeline.prospeccao');
        $pipelinePropostaUuid = ComercialSeedHelper::uuid('comercial.pipeline.proposta');
        $pipelineAnaliseUuid = ComercialSeedHelper::uuid('comercial.pipeline.analise');

        $pipelines = [
            [
                'uuid' => $pipelineProspeccaoUuid,
                'canal_origem_uuid' => ComercialSeedHelper::uuid('comercial.canal_origem.indicacao'),
                'pessoa_uuid' => $pessoas[0],
                'consultor_venda_uuid' => ComercialSeedHelper::uuid('comercial.consultor_venda.marcos-silva'),
                'funil' => 1,
                'nome_contato' => 'CARLOS PROSPECCAO',
                'ativo' => true,
                'deleted_at' => null,
                'created_at' => $now->copy()->subDays(3),
                'updated_at' => $now->copy()->subDays(3),
            ],
            [
                'uuid' => $pipelinePropostaUuid,
                'canal_origem_uuid' => ComercialSeedHelper::uuid('comercial.canal_origem.site'),
                'pessoa_uuid' => $pessoas[1] ?? $pessoas[0],
                'consultor_venda_uuid' => ComercialSeedHelper::uuid('comercial.consultor_venda.larissa-souza'),
                'funil' => 2,
                'nome_contato' => 'MARIANA PROPOSTA',
                'ativo' => true,
                'deleted_at' => null,
                'created_at' => $now->copy()->subDays(2),
                'updated_at' => $now->copy()->subDays(1),
            ],
            [
                'uuid' => $pipelineAnaliseUuid,
                'canal_origem_uuid' => ComercialSeedHelper::uuid('comercial.canal_origem.parceiro'),
                'pessoa_uuid' => $pessoas[2] ?? $pessoas[1] ?? $pessoas[0],
                'consultor_venda_uuid' => ComercialSeedHelper::uuid('comercial.consultor_venda.marcos-silva'),
                'funil' => 4,
                'nome_contato' => 'RENATA ANALISE',
                'ativo' => true,
                'deleted_at' => null,
                'created_at' => $now->copy()->subDay(),
                'updated_at' => $now,
            ],
        ];

        DB::table('comercial.pipeline')->upsert(
            $pipelines,
            ['uuid'],
            [
                'canal_origem_uuid',
                'pessoa_uuid',
                'consultor_venda_uuid',
                'funil',
                'nome_contato',
                'ativo',
                'deleted_at',
                'updated_at',
            ]
        );

        $pipelineProdutos = [
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.pipeline.proposta.produto.ciot'),
                'pipeline_uuid' => $pipelinePropostaUuid,
                'produto_servicos_uuid' => ConferenciaSeedHelper::PRODUTO_CIOT,
                'deleted_at' => null,
                'created_at' => $now->copy()->subDays(2),
                'updated_at' => $now->copy()->subDay(),
            ],
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.pipeline.proposta.produto.frete-digital'),
                'pipeline_uuid' => $pipelinePropostaUuid,
                'produto_servicos_uuid' => ConferenciaSeedHelper::PRODUTO_FRETE_DIGITAL,
                'deleted_at' => null,
                'created_at' => $now->copy()->subDays(2),
                'updated_at' => $now->copy()->subDay(),
            ],
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.pipeline.analise.produto.doc-frete'),
                'pipeline_uuid' => $pipelineAnaliseUuid,
                'produto_servicos_uuid' => ConferenciaSeedHelper::PRODUTO_DOC_FRETE,
                'deleted_at' => null,
                'created_at' => $now->copy()->subDay(),
                'updated_at' => $now,
            ],
        ];

        DB::table('comercial.pipeline_produto')->upsert(
            $pipelineProdutos,
            ['uuid'],
            ['pipeline_uuid', 'produto_servicos_uuid', 'deleted_at', 'updated_at']
        );

        $pipelineDetalhes = [
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.pipeline.proposta.produto.ciot.detalhe'),
                'pipeline_produto_uuid' => ComercialSeedHelper::uuid('comercial.pipeline.proposta.produto.ciot'),
                'plano_pagamento_uuid' => ComercialSeedHelper::uuid('comercial.plano_pagamento.30-60'),
                'tipo_faturamento_uuid' => ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.emissao'),
                'taxa' => 4.50,
                'deleted_at' => null,
                'created_at' => $now->copy()->subDays(2),
                'updated_at' => $now->copy()->subDay(),
            ],
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.pipeline.proposta.produto.frete-digital.detalhe'),
                'pipeline_produto_uuid' => ComercialSeedHelper::uuid('comercial.pipeline.proposta.produto.frete-digital'),
                'plano_pagamento_uuid' => ComercialSeedHelper::uuid('comercial.plano_pagamento.30-60-90'),
                'tipo_faturamento_uuid' => ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.consumo'),
                'taxa' => 6.75,
                'deleted_at' => null,
                'created_at' => $now->copy()->subDays(2),
                'updated_at' => $now->copy()->subDay(),
            ],
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.pipeline.analise.produto.doc-frete.detalhe'),
                'pipeline_produto_uuid' => ComercialSeedHelper::uuid('comercial.pipeline.analise.produto.doc-frete'),
                'plano_pagamento_uuid' => ComercialSeedHelper::uuid('comercial.plano_pagamento.30-dias'),
                'tipo_faturamento_uuid' => ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.emissao'),
                'taxa' => 3.25,
                'deleted_at' => null,
                'created_at' => $now->copy()->subDay(),
                'updated_at' => $now,
            ],
        ];

        DB::table('comercial.pipeline_produto_detalhe')->upsert(
            $pipelineDetalhes,
            ['uuid'],
            [
                'pipeline_produto_uuid',
                'plano_pagamento_uuid',
                'tipo_faturamento_uuid',
                'taxa',
                'deleted_at',
                'updated_at',
            ]
        );

        $transacoes = [
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.pipeline.prospeccao.funil-1'),
                'pipeline_uuid' => $pipelineProspeccaoUuid,
                'funil' => 1,
                'data' => $now->copy()->subDays(3),
            ],
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.pipeline.proposta.funil-1'),
                'pipeline_uuid' => $pipelinePropostaUuid,
                'funil' => 1,
                'data' => $now->copy()->subDays(2)->subHours(2),
            ],
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.pipeline.proposta.funil-2'),
                'pipeline_uuid' => $pipelinePropostaUuid,
                'funil' => 2,
                'data' => $now->copy()->subDays(2),
            ],
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.pipeline.analise.funil-1'),
                'pipeline_uuid' => $pipelineAnaliseUuid,
                'funil' => 1,
                'data' => $now->copy()->subDays(1)->subHours(6),
            ],
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.pipeline.analise.funil-2'),
                'pipeline_uuid' => $pipelineAnaliseUuid,
                'funil' => 2,
                'data' => $now->copy()->subDays(1)->subHours(4),
            ],
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.pipeline.analise.funil-3'),
                'pipeline_uuid' => $pipelineAnaliseUuid,
                'funil' => 3,
                'data' => $now->copy()->subDays(1)->subHours(2),
            ],
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.pipeline.analise.funil-4'),
                'pipeline_uuid' => $pipelineAnaliseUuid,
                'funil' => 4,
                'data' => $now->copy()->subHours(8),
            ],
        ];

        DB::table('comercial.transacoes_funil')->upsert(
            $transacoes,
            ['uuid'],
            ['pipeline_uuid', 'funil', 'data']
        );

        $analises = [
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.pipeline.analise.analise_credito'),
                'pipeline_uuid' => $pipelineAnaliseUuid,
                'analise_financeira' => 'Cliente com historico positivo e fluxo de caixa compativel com a proposta.',
                'parecer_juridico' => 'Documentacao societaria sem impedimentos relevantes para a contratacao.',
                'analise_risco' => 'Risco operacional baixo, com recorrencia de pagamento dentro do esperado.',
                'analise_contabil' => 'Balanco contabil coerente com o faturamento apresentado e sem inconsistencias relevantes.',
                'observacoes_finais' => 'Liberado para decisao final da diretoria comercial.',
                'created_at' => $now->copy()->subHours(6),
                'updated_at' => $now->copy()->subHours(2),
            ],
        ];

        DB::table('comercial.analise_credito')->upsert(
            $analises,
            ['uuid'],
            [
                'pipeline_uuid',
                'analise_financeira',
                'parecer_juridico',
                'analise_risco',
                'analise_contabil',
                'observacoes_finais',
                'updated_at',
            ]
        );

        $referencias = [
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.pipeline.analise.referencia-1'),
                'analise_credito_uuid' => ComercialSeedHelper::uuid('comercial.pipeline.analise.analise_credito'),
                'empresa' => 'FORNECEDOR ALFA LTDA',
                'nome' => 'CLAUDIA MORAES',
                'telefone' => '65999887766',
                'funcao' => 'FINANCEIRO',
                'created_at' => $now->copy()->subHours(5),
                'updated_at' => $now->copy()->subHours(5),
            ],
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.pipeline.analise.referencia-2'),
                'analise_credito_uuid' => ComercialSeedHelper::uuid('comercial.pipeline.analise.analise_credito'),
                'empresa' => 'PARCEIRO LOGISTICO BETA',
                'nome' => 'RODRIGO LIMA',
                'telefone' => '65999776655',
                'funcao' => 'GERENTE DE CONTAS',
                'created_at' => $now->copy()->subHours(4),
                'updated_at' => $now->copy()->subHours(4),
            ],
        ];

        DB::table('comercial.referencias_comerciais')->upsert(
            $referencias,
            ['uuid'],
            ['analise_credito_uuid', 'empresa', 'nome', 'telefone', 'funcao', 'updated_at']
        );

        $pareceres = [
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.pipeline.analise.parecer'),
                'analise_credito_uuid' => ComercialSeedHelper::uuid('comercial.pipeline.analise.analise_credito'),
                'parecer' => 'APROVADO',
                'motivo_alterar' => null,
                'observacoes' => 'Analise consolidada e aprovada sem ressalvas adicionais.',
                'created_at' => $now->copy()->subHours(2),
                'updated_at' => $now->copy()->subHours(2),
            ],
        ];

        DB::table('comercial.parecer_alta_direcao')->upsert(
            $pareceres,
            ['uuid'],
            ['analise_credito_uuid', 'parecer', 'motivo_alterar', 'observacoes', 'updated_at']
        );

        $anotacoes = [
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.pipeline.proposta.anotacao-1'),
                'pipeline_uuid' => $pipelinePropostaUuid,
                'nota' => 'Cliente sinalizou interesse em ajustar a taxa comercial antes do envio da proposta final.',
                'funil' => 2,
                'usuario_uuid' => $usuarioUuid,
                'created_at' => $now->copy()->subDay(),
                'updated_at' => $now->copy()->subDay(),
            ],
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.pipeline.analise.anotacao-1'),
                'pipeline_uuid' => $pipelineAnaliseUuid,
                'nota' => 'Analise financeira revisada e encaminhada para parecer da alta direcao.',
                'funil' => 4,
                'usuario_uuid' => $usuarioUuid,
                'created_at' => $now->copy()->subHours(3),
                'updated_at' => $now->copy()->subHours(3),
            ],
        ];

        DB::table('comercial.anotacoes')->upsert(
            $anotacoes,
            ['uuid'],
            ['pipeline_uuid', 'nota', 'funil', 'usuario_uuid', 'updated_at']
        );

        $logs = [
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.pipeline.prospeccao.log-create'),
                'pipeline_uuid' => $pipelineProspeccaoUuid,
                'usuario_uuid' => $usuarioUuid,
                'acao' => 'create',
                'entidade' => 'pipeline',
                'entidade_uuid' => $pipelineProspeccaoUuid,
                'antes' => null,
                'depois' => json_encode([
                    'uuid' => $pipelineProspeccaoUuid,
                    'funil' => 1,
                    'nome_contato' => 'CARLOS PROSPECCAO',
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'created_at' => $now->copy()->subDays(3),
            ],
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.pipeline.proposta.log-create'),
                'pipeline_uuid' => $pipelinePropostaUuid,
                'usuario_uuid' => $usuarioUuid,
                'acao' => 'create',
                'entidade' => 'pipeline',
                'entidade_uuid' => $pipelinePropostaUuid,
                'antes' => null,
                'depois' => json_encode([
                    'uuid' => $pipelinePropostaUuid,
                    'funil' => 2,
                    'nome_contato' => 'MARIANA PROPOSTA',
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'created_at' => $now->copy()->subDays(2),
            ],
            [
                'uuid' => ComercialSeedHelper::uuid('comercial.pipeline.analise.log-update'),
                'pipeline_uuid' => $pipelineAnaliseUuid,
                'usuario_uuid' => $usuarioUuid,
                'acao' => 'update',
                'entidade' => 'analise_credito',
                'entidade_uuid' => ComercialSeedHelper::uuid('comercial.pipeline.analise.analise_credito'),
                'antes' => json_encode([
                    'analise_financeira' => null,
                    'parecer_juridico' => null,
                    'analise_risco' => null,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'depois' => json_encode([
                    'analise_financeira' => 'Cliente com historico positivo e fluxo de caixa compativel com a proposta.',
                    'parecer_juridico' => 'Documentacao societaria sem impedimentos relevantes para a contratacao.',
                    'analise_risco' => 'Risco operacional baixo, com recorrencia de pagamento dentro do esperado.',
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'created_at' => $now->copy()->subHours(2),
            ],
        ];

        DB::table('comercial.pipeline_log')->upsert(
            $logs,
            ['uuid'],
            ['pipeline_uuid', 'usuario_uuid', 'acao', 'entidade', 'entidade_uuid', 'antes', 'depois', 'created_at']
        );
    }
}
