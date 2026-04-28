<?php

namespace Tests\Feature\Protocolo;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProtocoloMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_protocolo_tables_are_created_with_expected_columns_and_foreign_keys(): void
    {
        $this->assertTrue(Schema::hasTable('protocolo.lote'));
        $this->assertTrue(Schema::hasColumns('protocolo.lote', [
            'uuid',
            'codigo',
            'created_at',
            'updated_at',
        ]));

        $this->assertTrue(Schema::hasTable('protocolo.protocolo'));
        $this->assertTrue(Schema::hasColumns('protocolo.protocolo', [
            'uuid',
            'lote_uuid',
            'codigo',
            'barcode',
            'pessoa_remetente_uuid',
            'pessoa_destinatario_uuid',
            'data_criacao',
            'enviado_em',
            'recepcionado_em',
            'triado_em',
            'expedido_em',
            'chegou_em',
            'cancelado_em',
            'cancelado_por_uuid',
            'motivo_cancelamento',
            'created_at',
            'updated_at',
        ]));

        $this->assertFalse(Schema::hasColumn('protocolo.protocolo', 'cancelado'));
        $this->assertFalse(Schema::hasColumn('protocolo.protocolo', 'finalizado'));
        $this->assertFalse(Schema::hasColumn('protocolo.protocolo', 'recepcao'));
        $this->assertFalse(Schema::hasColumn('protocolo.protocolo', 'observacao'));

        $this->assertTrue(Schema::hasTable('protocolo.protocolo_lancamento'));
        $this->assertTrue(Schema::hasColumns('protocolo.protocolo_lancamento', [
            'uuid',
            'protocolo_uuid',
            'lancamento_uuid',
            'produto_servicos_uuid',
            'conferido',
            'data_conferido',
            'status_conferencia',
            'justificativa_rejeicao',
            'usuario_conferente_uuid',
            'observacao',
            'adicionado_manualmente',
            'pre_expedicao',
            'existe',
            'expedicao_aproms',
            'ativo',
            'desvinculado_em',
            'desvinculado_motivo',
            'created_at',
            'updated_at',
        ]));

        $this->assertTrue(Schema::hasTable('protocolo.recepcao_protocolo'));
        $this->assertTrue(Schema::hasColumns('protocolo.recepcao_protocolo', [
            'uuid',
            'protocolo_uuid',
            'nome_entregador',
            'documento_entregador',
            'avariado',
            'obs_avaria',
            'via_recebimento',
            'numero_registro',
            'created_at',
            'updated_at',
        ]));

        $this->assertTrue(Schema::hasTable('protocolo.despacho_protocolo'));
        $this->assertTrue(Schema::hasColumns('protocolo.despacho_protocolo', [
            'uuid',
            'protocolo_uuid',
            'usuario_uuid',
            'created_at',
            'updated_at',
        ]));

        $this->assertForeignKeyExists('protocolo', 'protocolo', 'protocolo_protocolo_lote_uuid_foreign');
        $this->assertForeignKeyExists('protocolo', 'protocolo', 'protocolo_protocolo_pessoa_remetente_uuid_foreign');
        $this->assertForeignKeyExists('protocolo', 'protocolo', 'protocolo_protocolo_pessoa_destinatario_uuid_foreign');
        $this->assertForeignKeyExists('protocolo', 'protocolo_lancamento', 'protocolo_protocolo_lancamento_protocolo_uuid_foreign');
        $this->assertForeignKeyExists('protocolo', 'protocolo_lancamento', 'protocolo_protocolo_lancamento_lancamento_uuid_foreign');
        $this->assertForeignKeyExists('protocolo', 'protocolo_lancamento', 'protocolo_protocolo_lancamento_produto_servicos_uuid_foreign');
        $this->assertForeignKeyExists('protocolo', 'protocolo_lancamento', 'protocolo_protocolo_lancamento_usuario_conferente_uuid_foreign');
        $this->assertForeignKeyExists('protocolo', 'recepcao_protocolo', 'protocolo_recepcao_protocolo_protocolo_uuid_foreign');
        $this->assertForeignKeyExists('protocolo', 'despacho_protocolo', 'protocolo_despacho_protocolo_protocolo_uuid_foreign');
        $this->assertForeignKeyExists('protocolo', 'despacho_protocolo', 'protocolo_despacho_protocolo_usuario_uuid_foreign');
        $this->assertForeignKeyExists('protocolo', 'protocolo', 'protocolo_protocolo_cancelado_por_uuid_foreign');
        $this->assertIndexExists('protocolo', 'protocolo_lancamento_lancamento_ativo_unique');
    }

    private function assertForeignKeyExists(string $schema, string $table, string $constraintName): void
    {
        $exists = DB::table('information_schema.table_constraints')
            ->where('table_schema', $schema)
            ->where('table_name', $table)
            ->where('constraint_type', 'FOREIGN KEY')
            ->where('constraint_name', $constraintName)
            ->exists();

        $this->assertTrue($exists, "Expected foreign key {$constraintName} on {$schema}.{$table}");
    }

    private function assertIndexExists(string $schema, string $indexName): void
    {
        $exists = DB::table('pg_indexes')
            ->where('schemaname', $schema)
            ->where('indexname', $indexName)
            ->exists();

        $this->assertTrue($exists, "Expected index {$schema}.{$indexName}");
    }
}
