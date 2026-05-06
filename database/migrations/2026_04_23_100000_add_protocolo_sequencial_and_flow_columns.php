<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! $this->columnExists('protocolo.protocolo', 'numero_sequencial')) {
            DB::statement('ALTER TABLE protocolo.protocolo ADD COLUMN numero_sequencial BIGSERIAL');
        }

        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS protocolo_protocolo_numero_sequencial_unique ON protocolo.protocolo (numero_sequencial)');

        DB::statement("ALTER TABLE protocolo.protocolo ADD COLUMN IF NOT EXISTS status VARCHAR(40) NOT NULL DEFAULT 'RECEPCIONADO'");
        DB::statement('ALTER TABLE protocolo.protocolo ADD COLUMN IF NOT EXISTS identificado BOOLEAN NOT NULL DEFAULT FALSE');
        DB::statement('ALTER TABLE protocolo.protocolo ADD COLUMN IF NOT EXISTS dados_envio JSONB NULL');
        DB::statement('ALTER TABLE protocolo.protocolo ADD COLUMN IF NOT EXISTS transportadora_uuid UUID NULL');
        DB::statement('ALTER TABLE protocolo.protocolo ADD COLUMN IF NOT EXISTS quantidade_documentos INTEGER NULL');
        DB::statement('ALTER TABLE protocolo.protocolo ADD COLUMN IF NOT EXISTS chegada_em TIMESTAMP WITHOUT TIME ZONE NULL');
        DB::statement('ALTER TABLE protocolo.protocolo ADD COLUMN IF NOT EXISTS concluido_em TIMESTAMP WITHOUT TIME ZONE NULL');
        DB::statement('ALTER TABLE protocolo.protocolo ADD COLUMN IF NOT EXISTS finalizado_em TIMESTAMP WITHOUT TIME ZONE NULL');
        DB::statement('ALTER TABLE protocolo.protocolo ADD COLUMN IF NOT EXISTS funcionario_responsavel_uuid UUID NULL');
        DB::statement('ALTER TABLE protocolo.protocolo ADD COLUMN IF NOT EXISTS observacoes TEXT NULL');

        DB::statement('ALTER TABLE protocolo.recepcao_protocolo ADD COLUMN IF NOT EXISTS quantidade_total INTEGER NULL');
        DB::statement('ALTER TABLE protocolo.recepcao_protocolo ADD COLUMN IF NOT EXISTS funcionario_responsavel_uuid UUID NULL');
        DB::statement('ALTER TABLE protocolo.recepcao_protocolo ADD COLUMN IF NOT EXISTS observacoes TEXT NULL');
        DB::statement('ALTER TABLE protocolo.recepcao_protocolo ADD COLUMN IF NOT EXISTS envelopes_identificados BOOLEAN NOT NULL DEFAULT FALSE');

        $this->addForeignKeyIfMissing(
            'protocolo.protocolo',
            'protocolo_protocolo_transportadora_uuid_foreign',
            'ALTER TABLE protocolo.protocolo ADD CONSTRAINT protocolo_protocolo_transportadora_uuid_foreign FOREIGN KEY (transportadora_uuid) REFERENCES crm.transportadora(pessoa_uuid) ON DELETE RESTRICT'
        );
        $this->addForeignKeyIfMissing(
            'protocolo.protocolo',
            'protocolo_protocolo_funcionario_responsavel_uuid_foreign',
            'ALTER TABLE protocolo.protocolo ADD CONSTRAINT protocolo_protocolo_funcionario_responsavel_uuid_foreign FOREIGN KEY (funcionario_responsavel_uuid) REFERENCES auth.usuario(uuid) ON DELETE RESTRICT'
        );
        $this->addForeignKeyIfMissing(
            'protocolo.recepcao_protocolo',
            'protocolo_recepcao_protocolo_funcionario_responsavel_uuid_foreign',
            'ALTER TABLE protocolo.recepcao_protocolo ADD CONSTRAINT protocolo_recepcao_protocolo_funcionario_responsavel_uuid_foreign FOREIGN KEY (funcionario_responsavel_uuid) REFERENCES auth.usuario(uuid) ON DELETE RESTRICT'
        );
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE protocolo.recepcao_protocolo DROP CONSTRAINT IF EXISTS protocolo_recepcao_protocolo_funcionario_responsavel_uuid_foreign');
        DB::statement('ALTER TABLE protocolo.protocolo DROP CONSTRAINT IF EXISTS protocolo_protocolo_funcionario_responsavel_uuid_foreign');
        DB::statement('ALTER TABLE protocolo.protocolo DROP CONSTRAINT IF EXISTS protocolo_protocolo_transportadora_uuid_foreign');

        DB::statement('ALTER TABLE protocolo.recepcao_protocolo DROP COLUMN IF EXISTS envelopes_identificados');
        DB::statement('ALTER TABLE protocolo.recepcao_protocolo DROP COLUMN IF EXISTS observacoes');
        DB::statement('ALTER TABLE protocolo.recepcao_protocolo DROP COLUMN IF EXISTS funcionario_responsavel_uuid');
        DB::statement('ALTER TABLE protocolo.recepcao_protocolo DROP COLUMN IF EXISTS quantidade_total');

        DB::statement('ALTER TABLE protocolo.protocolo DROP COLUMN IF EXISTS observacoes');
        DB::statement('ALTER TABLE protocolo.protocolo DROP COLUMN IF EXISTS funcionario_responsavel_uuid');
        DB::statement('ALTER TABLE protocolo.protocolo DROP COLUMN IF EXISTS finalizado_em');
        DB::statement('ALTER TABLE protocolo.protocolo DROP COLUMN IF EXISTS concluido_em');
        DB::statement('ALTER TABLE protocolo.protocolo DROP COLUMN IF EXISTS chegada_em');
        DB::statement('ALTER TABLE protocolo.protocolo DROP COLUMN IF EXISTS quantidade_documentos');
        DB::statement('ALTER TABLE protocolo.protocolo DROP COLUMN IF EXISTS transportadora_uuid');
        DB::statement('ALTER TABLE protocolo.protocolo DROP COLUMN IF EXISTS dados_envio');
        DB::statement('ALTER TABLE protocolo.protocolo DROP COLUMN IF EXISTS identificado');
        DB::statement('ALTER TABLE protocolo.protocolo DROP COLUMN IF EXISTS status');

        DB::statement('ALTER TABLE protocolo.protocolo DROP COLUMN IF EXISTS numero_sequencial');
    }

    private function columnExists(string $table, string $column): bool
    {
        return DB::table('information_schema.columns')
            ->where('table_schema', strtok($table, '.'))
            ->where('table_name', substr(strrchr($table, '.'), 1))
            ->where('column_name', $column)
            ->exists();
    }

    private function constraintExists(string $table, string $constraint): bool
    {
        return DB::table('information_schema.table_constraints')
            ->where('table_schema', strtok($table, '.'))
            ->where('table_name', substr(strrchr($table, '.'), 1))
            ->where('constraint_name', $constraint)
            ->exists();
    }

    private function addForeignKeyIfMissing(string $table, string $constraint, string $sql): void
    {
        if (! $this->constraintExists($table, $constraint)) {
            DB::statement($sql);
        }
    }
};
