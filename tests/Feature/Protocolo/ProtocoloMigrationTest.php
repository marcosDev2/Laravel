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
            'recepcao',
            'data_recepcao',
            'pre_triagem',
            'triagem',
            'data_triagem',
            'expedicao',
            'data_expedicao',
            'pessoa_remetente_uuid',
            'pessoa_destinatario_uuid',
            'cancelado',
            'data_criacao',
            'despacho',
            'data_despacho',
            'finalizado',
            'observacao',
            'created_at',
            'updated_at',
        ]));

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
}
