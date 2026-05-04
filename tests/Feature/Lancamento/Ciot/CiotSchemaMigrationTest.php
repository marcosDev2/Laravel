<?php

namespace Tests\Feature\Lancamento\Ciot;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CiotSchemaMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_ciot_persistence_uses_generic_integration_table(): void
    {
        $this->assertTrue(Schema::hasColumn('lancamento.lancamento', 'numero_unico'));
        $this->assertTrue(Schema::hasTable('lancamento.lancamento_integracao'));
        $this->assertTrue(Schema::hasTable('lancamento.lancamento_detalhado_contratante'));
        $this->assertFalse(Schema::hasTable('lancamento.lancamento_detalhado_ciot'));
        $this->assertFalse(Schema::hasColumn('lancamento.lancamento_integracao', 'integracao_acesso_uuid'));
        $this->assertFalse(Schema::hasColumn('lancamento.lancamento_integracao', 'contratante_transportadora_uuid'));
        $this->assertFalse(Schema::hasColumn('lancamento.lancamento_integracao', 'contratante_rntrc'));
        $this->assertFalse(Schema::hasColumn('lancamento.lancamento_integracao', 'numero_integracao'));
        $this->assertFalse(Schema::hasColumn('lancamento.lancamento_integracao', 'numero_base_integracao'));
        $this->assertTrue(Schema::hasColumn('lancamento.lancamento_integracao', 'integracao_token_uuid'));
        $this->assertTrue(Schema::hasColumn('lancamento.lancamento_integracao', 'protocolo_antt_encerramento'));
        $this->assertTrue(Schema::hasColumn('lancamento.lancamento_integracao', 'dados_encerramento'));
        $this->assertTrue(Schema::hasColumn('lancamento.lancamento_integracao', 'resposta_antt_encerramento'));
        $this->assertTrue(Schema::hasColumn('lancamento.lancamento_integracao', 'encerrado_em'));
    }

    public function test_integration_token_tables_exist(): void
    {
        $this->assertTrue(Schema::hasTable('lancamento.integracao_tokens'));
        $this->assertTrue(Schema::hasTable('lancamento.integracao_token_produtos'));
        $this->assertFalse(Schema::hasTable('lancamento.integracao_acesso'));
        $this->assertFalse(Schema::hasTable('lancamento.integracao_acesso_emitente'));
    }
}
