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
}
