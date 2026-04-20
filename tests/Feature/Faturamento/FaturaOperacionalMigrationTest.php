<?php

namespace Tests\Feature\Faturamento;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FaturaOperacionalMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_faturamento_fatura_table_is_created_with_expected_columns(): void
    {
        $this->assertTrue(Schema::hasTable('faturamento.fatura'));
        $this->assertTrue(Schema::hasColumns('faturamento.fatura', [
            'uuid',
            'pessoa_uuid',
            'produto_servicos_uuid',
            'parametro_fatura_uuid',
            'plano_pagamento_uuid',
            'tipo_faturamento_uuid',
            'data',
            'regra_origem',
            'tipo',
            'status',
            'periodo_inicio',
            'periodo_fim',
            'data_vencimento',
            'taxa_snapshot',
            'valor_bruto',
            'valor_taxa',
            'valor_final',
            'envio_valor',
            'financeiro_integrado',
            'financeiro_fatura_uuid',
            'created_at',
            'updated_at',
        ]));
    }

    public function test_faturamento_fatura_item_table_is_created_with_expected_columns(): void
    {
        $this->assertTrue(Schema::hasTable('faturamento.fatura_item'));
        $this->assertTrue(Schema::hasColumns('faturamento.fatura_item', [
            'uuid',
            'fatura_uuid',
            'fato_gerador_tipo',
            'lancamento_uuid',
            'lancamento_item_uuid',
            'operacao_uuid',
            'tipo_documento_uuid',
            'data_origem',
            'valor_origem',
            'valor_taxa',
            'valor_total',
            'metadata',
            'created_at',
            'updated_at',
        ]));
    }

    public function test_faturamento_parametros_and_financeiro_link_tables_include_financial_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('faturamento.parametros_fatura', [
            'taxa_pagamento_agencia',
            'historico_uuid_lancamento',
            'categoria_financeira_uuid_lancamento',
            'centro_custo_uuid_lancamento',
            'conta_fluxo_uuid_lancamento',
            'historico_uuid_consumo',
            'categoria_financeira_uuid_consumo',
            'centro_custo_uuid_consumo',
            'conta_fluxo_uuid_consumo',
        ]));

        $this->assertTrue(Schema::hasTable('faturamento.fatura_financeiro'));
        $this->assertTrue(Schema::hasColumns('faturamento.fatura_financeiro', [
            'uuid',
            'fatura_uuid',
            'financeiro_fatura_uuid',
            'created_at',
            'updated_at',
        ]));
    }
}
