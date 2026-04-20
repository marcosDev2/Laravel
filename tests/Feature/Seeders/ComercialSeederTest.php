<?php

namespace Tests\Feature\Seeders;

use Database\Seeders\Auth\AdminUserSeeder;
use Database\Seeders\Comercial\ComercialSeedHelper;
use Database\Seeders\Comercial\ComercialSeeder;
use Database\Seeders\Crm\EmpresaConferenciaSeeder;
use Database\Seeders\Crm\PessoaConferenciaSeeder;
use Database\Seeders\Crm\PessoaTransportadoraConferenciaSeeder;
use Database\Seeders\Crm\PostoConferenciaSeeder;
use Database\Seeders\Crm\TransportadoraConferenciaSeeder;
use Database\Seeders\Faturamento\ConferenciaSeedHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ComercialSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_comercial_seeder_populates_support_tables_and_pipeline_data(): void
    {
        $this->seedRequiredData();

        $this->seed(ComercialSeeder::class);
        $this->seed(ComercialSeeder::class);

        $pipelineAnaliseUuid = ComercialSeedHelper::uuid('comercial.pipeline.analise');
        $pipelineProdutoUuid = ComercialSeedHelper::uuid('comercial.pipeline.analise.produto.doc-frete');
        $analiseCreditoUuid = ComercialSeedHelper::uuid('comercial.pipeline.analise.analise_credito');

        $this->assertDatabaseHas('comercial.plano_pagamento', [
            'uuid' => ComercialSeedHelper::uuid('comercial.plano_pagamento.30-60'),
            'nome' => '30/60',
            'parcela_quantidade' => 2,
            'parcela_prazo' => 30,
        ]);

        $this->assertDatabaseHas('comercial.consultor_venda', [
            'uuid' => ComercialSeedHelper::uuid('comercial.consultor_venda.marcos-silva'),
            'nome' => 'MARCOS SILVA',
            'email' => 'marcos.silva@example.com',
        ]);

        $this->assertDatabaseHas('comercial.canal_origem', [
            'uuid' => ComercialSeedHelper::uuid('comercial.canal_origem.indicacao'),
            'nome' => 'INDICACAO',
        ]);

        $this->assertDatabaseHas('comercial.tipo_faturamento', [
            'uuid' => ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.emissao'),
            'nome' => 'SEMANAL EMISSAO',
        ]);

        $this->assertDatabaseHas('comercial.tipo_faturamento_origem_documento', [
            'uuid' => ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.emissao.origem.emissao.saldo'),
            'tipo_faturamento_uuid' => ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.emissao'),
            'nome_origem' => 'EMISSAO',
            'tipo_documento_uuid' => 'e1616344-d559-4ee7-9363-501de9e934e8',
        ]);

        $this->assertDatabaseHas('comercial.pipeline_documento_tipo', [
            'uuid' => ComercialSeedHelper::uuid('comercial.pipeline_documento_tipo.contrato-social-alteracao'),
            'nome' => 'Contrato Social / Alteração',
            'somente_transportadora' => false,
            'ordem' => 1,
            'ativo' => true,
        ]);

        $this->assertDatabaseHas('comercial.pipeline_documento_tipo', [
            'uuid' => ComercialSeedHelper::uuid('comercial.pipeline_documento_tipo.modelo-carta-frete'),
            'nome' => 'Modelo de Carta Frete',
            'somente_transportadora' => true,
            'ordem' => 13,
            'ativo' => true,
        ]);

        $this->assertDatabaseHas('comercial.tipo_faturamento_dias', [
            'uuid' => ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.emissao.dia-2'),
            'tipo_faturamento_uuid' => ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.emissao'),
            'plano_pagamento_uuid' => ComercialSeedHelper::uuid('comercial.plano_pagamento.30-dias'),
            'dias' => 2,
        ]);

        $this->assertDatabaseHas('comercial.tipo_faturamento_execucao_dias', [
            'uuid' => ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.emissao.dia-2.exec-1'),
            'tipo_faturamento_dia_uuid' => ComercialSeedHelper::uuid('comercial.tipo_faturamento.semanal.emissao.dia-2'),
            'dias' => 1,
        ]);

        $this->assertDatabaseHas('comercial.pipeline', [
            'uuid' => $pipelineAnaliseUuid,
            'funil' => 4,
            'nome_contato' => 'RENATA ANALISE',
        ]);

        $this->assertDatabaseHas('comercial.pipeline_produto', [
            'uuid' => $pipelineProdutoUuid,
            'pipeline_uuid' => $pipelineAnaliseUuid,
            'produto_servicos_uuid' => ConferenciaSeedHelper::PRODUTO_DOC_FRETE,
        ]);

        $this->assertDatabaseHas('comercial.pipeline_produto_detalhe', [
            'uuid' => ComercialSeedHelper::uuid('comercial.pipeline.analise.produto.doc-frete.detalhe'),
            'pipeline_produto_uuid' => $pipelineProdutoUuid,
            'taxa' => 3.25,
            'taxa_pagamento_agencia' => 1.10,
        ]);

        $this->assertDatabaseHas('comercial.transacoes_funil', [
            'uuid' => ComercialSeedHelper::uuid('comercial.pipeline.analise.funil-4'),
            'pipeline_uuid' => $pipelineAnaliseUuid,
            'funil' => 4,
        ]);

        $this->assertDatabaseHas('comercial.analise_credito', [
            'uuid' => $analiseCreditoUuid,
            'pipeline_uuid' => $pipelineAnaliseUuid,
            'analise_contabil' => 'Balanco contabil coerente com o faturamento apresentado e sem inconsistencias relevantes.',
        ]);

        $this->assertDatabaseHas('comercial.referencias_comerciais', [
            'uuid' => ComercialSeedHelper::uuid('comercial.pipeline.analise.referencia-1'),
            'analise_credito_uuid' => $analiseCreditoUuid,
            'empresa' => 'FORNECEDOR ALFA LTDA',
        ]);

        $this->assertDatabaseHas('comercial.parecer_alta_direcao', [
            'uuid' => ComercialSeedHelper::uuid('comercial.pipeline.analise.parecer'),
            'analise_credito_uuid' => $analiseCreditoUuid,
            'parecer' => 'APROVADO',
            'observacoes' => 'Analise consolidada e aprovada sem ressalvas adicionais.',
        ]);

        $this->assertDatabaseHas('comercial.anotacoes', [
            'uuid' => ComercialSeedHelper::uuid('comercial.pipeline.analise.anotacao-1'),
            'pipeline_uuid' => $pipelineAnaliseUuid,
            'funil' => 4,
        ]);

        $this->assertDatabaseHas('comercial.pipeline_log', [
            'uuid' => ComercialSeedHelper::uuid('comercial.pipeline.analise.log-update'),
            'pipeline_uuid' => $pipelineAnaliseUuid,
            'acao' => 'update',
            'entidade' => 'analise_credito',
        ]);

        $this->assertSame(
            3,
            DB::table('comercial.pipeline')
                ->whereIn('uuid', [
                    ComercialSeedHelper::uuid('comercial.pipeline.prospeccao'),
                    ComercialSeedHelper::uuid('comercial.pipeline.proposta'),
                    ComercialSeedHelper::uuid('comercial.pipeline.analise'),
                ])
                ->count()
        );
    }

    private function seedRequiredData(): void
    {
        $this->seed([
            AdminUserSeeder::class,
            PessoaConferenciaSeeder::class,
            PessoaTransportadoraConferenciaSeeder::class,
            EmpresaConferenciaSeeder::class,
            PostoConferenciaSeeder::class,
            TransportadoraConferenciaSeeder::class,
        ]);
    }
}
