<?php

namespace Tests\Feature\Comercial;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PipelineMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_pipeline_tables_are_created_with_expected_columns(): void
    {
        $this->assertTrue(Schema::hasTable('comercial.pipeline'));
        $this->assertTrue(Schema::hasColumns('comercial.pipeline', [
            'uuid',
            'canal_origem_uuid',
            'pessoa_uuid',
            'consultor_venda_uuid',
            'funil',
            'nome_contato',
            'ativo',
            'visualizada',
            'created_at',
            'updated_at',
            'deleted_at',
        ]));

        $this->assertTrue(Schema::hasColumns('comercial.transacoes_funil', [
            'uuid',
            'pipeline_uuid',
            'funil',
            'data',
        ]));

        $this->assertTrue(Schema::hasColumns('comercial.anotacoes', [
            'uuid',
            'pipeline_uuid',
            'nota',
            'funil',
            'usuario_uuid',
        ]));

        $this->assertTrue(Schema::hasColumns('comercial.anotacoes_anexo', [
            'uuid',
            'anotacoes_uuid',
            'tipo',
            'referencia_inline',
            'nome_original',
            'disk',
            'pasta',
        ]));

        $this->assertTrue(Schema::hasColumns('comercial.analise_credito', [
            'uuid',
            'pipeline_uuid',
            'analise_financeira',
            'parecer_juridico',
            'analise_risco',
            'analise_contabil',
            'limite_desejado',
            'parecer_analise',
            'observacoes_finais',
        ]));

        $this->assertTrue(Schema::hasColumns('comercial.analise_credito_anexo', [
            'uuid',
            'analise_credito_uuid',
            'pasta',
        ]));

        $this->assertTrue(Schema::hasColumns('comercial.referencias_comerciais', [
            'uuid',
            'analise_credito_uuid',
            'empresa',
            'nome',
            'telefone',
            'funcao',
        ]));

        $this->assertTrue(Schema::hasColumns('comercial.parecer_alta_direcao', [
            'uuid',
            'analise_credito_uuid',
            'parecer',
            'motivo_alterar',
            'observacoes',
            'motivo_reprovacao_uuid',
        ]));

        $this->assertTrue(Schema::hasColumns('comercial.motivo_reprovacao', [
            'uuid',
            'nome',
            'ativo',
            'created_at',
            'updated_at',
            'deleted_at',
        ]));

        $this->assertTrue(Schema::hasColumns('comercial.pipeline_documento_tipo', [
            'uuid',
            'nome',
            'somente_transportadora',
            'ordem',
            'ativo',
            'created_at',
            'updated_at',
            'deleted_at',
        ]));

        $this->assertTrue(Schema::hasColumns('comercial.pipeline_documento', [
            'uuid',
            'pipeline_uuid',
            'pipeline_documento_tipo_uuid',
            'usuario_uuid',
            'pasta',
            'nome_original',
            'disk',
            'created_at',
            'updated_at',
            'deleted_at',
        ]));

        $this->assertTrue(Schema::hasColumns('comercial.pipeline_sla_funil', [
            'uuid',
            'funil',
            'dias',
            'created_at',
            'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('comercial.pipeline_contrato', [
            'uuid',
            'pipeline_uuid',
            'envelope_id',
            'status',
            'arquivo_path',
            'assinado_em',
            'created_at',
            'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('comercial.pipeline_contrato_participante', [
            'uuid',
            'pipeline_uuid',
            'pessoa_uuid',
            'tipo',
            'nome',
            'cpf_cnpj',
            'email',
            'created_at',
            'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('crm.pessoa', [
            'fiador',
            'representante_legal',
        ]));

        $this->assertTrue(Schema::hasColumns('comercial.tipo_faturamento_dias', [
            'uuid',
            'tipo_faturamento_uuid',
            'plano_pagamento_uuid',
            'dias',
            'created_at',
            'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('comercial.pipeline_produto_detalhe', [
            'uuid',
            'pipeline_produto_uuid',
            'tipo_faturamento_uuid',
            'taxa',
            'taxa_pagamento_agencia',
            'created_at',
            'updated_at',
            'deleted_at',
        ]));

        $this->assertTrue(Schema::hasTable('faturamento.parametros_fatura'));
        $this->assertTrue(Schema::hasColumns('faturamento.parametros_fatura', [
            'uuid',
            'pessoa_uuid',
            'produto_servicos_uuid',
            'tipo_faturamento_uuid',
            'taxa',
            'taxa_pagamento_agencia',
            'historico_uuid_lancamento',
            'categoria_financeira_uuid_lancamento',
            'centro_custo_uuid_lancamento',
            'conta_fluxo_uuid_lancamento',
            'historico_uuid_consumo',
            'categoria_financeira_uuid_consumo',
            'centro_custo_uuid_consumo',
            'conta_fluxo_uuid_consumo',
            'ativo',
        ]));

        $this->assertTrue(Schema::hasColumns('comercial.pipeline_produto_detalhe', [
            'uuid',
            'pipeline_produto_uuid',
            'tipo_faturamento_uuid',
            'taxa',
            'taxa_pagamento_agencia',
        ]));
    }
}
