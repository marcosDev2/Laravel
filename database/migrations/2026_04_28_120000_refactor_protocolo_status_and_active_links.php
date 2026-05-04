<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE protocolo.protocolo ADD COLUMN IF NOT EXISTS cancelado_em TIMESTAMP WITHOUT TIME ZONE NULL');
        DB::statement('ALTER TABLE protocolo.protocolo ADD COLUMN IF NOT EXISTS cancelado_por_uuid UUID NULL');
        DB::statement('ALTER TABLE protocolo.protocolo ADD COLUMN IF NOT EXISTS motivo_cancelamento TEXT NULL');
        DB::statement('ALTER TABLE protocolo.protocolo ADD COLUMN IF NOT EXISTS enviado_em TIMESTAMP WITHOUT TIME ZONE NULL');
        DB::statement('ALTER TABLE protocolo.protocolo ADD COLUMN IF NOT EXISTS recepcionado_em TIMESTAMP WITHOUT TIME ZONE NULL');
        DB::statement('ALTER TABLE protocolo.protocolo ADD COLUMN IF NOT EXISTS triado_em TIMESTAMP WITHOUT TIME ZONE NULL');
        DB::statement('ALTER TABLE protocolo.protocolo ADD COLUMN IF NOT EXISTS expedido_em TIMESTAMP WITHOUT TIME ZONE NULL');
        DB::statement('ALTER TABLE protocolo.protocolo ADD COLUMN IF NOT EXISTS chegou_em TIMESTAMP WITHOUT TIME ZONE NULL');

        DB::statement('ALTER TABLE protocolo.protocolo_lancamento ADD COLUMN IF NOT EXISTS ativo BOOLEAN NOT NULL DEFAULT TRUE');
        DB::statement('ALTER TABLE protocolo.protocolo_lancamento ADD COLUMN IF NOT EXISTS desvinculado_em TIMESTAMP WITHOUT TIME ZONE NULL');
        DB::statement('ALTER TABLE protocolo.protocolo_lancamento ADD COLUMN IF NOT EXISTS desvinculado_motivo VARCHAR(80) NULL');

        $this->addForeignKeyIfMissing(
            'protocolo.protocolo',
            'protocolo_protocolo_cancelado_por_uuid_foreign',
            'ALTER TABLE protocolo.protocolo ADD CONSTRAINT protocolo_protocolo_cancelado_por_uuid_foreign FOREIGN KEY (cancelado_por_uuid) REFERENCES auth.usuario(uuid) ON DELETE RESTRICT'
        );

        DB::statement("UPDATE protocolo.protocolo SET chegou_em = chegada_em WHERE chegou_em IS NULL AND chegada_em IS NOT NULL");
        DB::statement("UPDATE protocolo.protocolo SET triado_em = data_triagem WHERE triado_em IS NULL AND data_triagem IS NOT NULL");
        DB::statement("UPDATE protocolo.protocolo SET expedido_em = data_expedicao WHERE expedido_em IS NULL AND data_expedicao IS NOT NULL");
        DB::statement("UPDATE protocolo.protocolo SET enviado_em = data_criacao WHERE enviado_em IS NULL AND status = 'PRE_TRIAGEM'");
        DB::statement("UPDATE protocolo.protocolo SET recepcionado_em = data_recepcao WHERE recepcionado_em IS NULL AND data_recepcao IS NOT NULL");
        DB::statement("UPDATE protocolo.protocolo SET finalizado_em = concluido_em WHERE finalizado_em IS NULL AND concluido_em IS NOT NULL");
        DB::statement("UPDATE protocolo.protocolo SET status = 'CANCELADO' WHERE cancelado = TRUE AND status <> 'CANCELADO'");

        DB::statement(<<<'SQL'
            UPDATE protocolo.protocolo_lancamento pl
            SET ativo = FALSE,
                desvinculado_em = COALESCE(pl.desvinculado_em, p.cancelado_em, p.finalizado_em, now()),
                desvinculado_motivo = COALESCE(pl.desvinculado_motivo, lower(p.status))
            FROM protocolo.protocolo p
            WHERE p.uuid = pl.protocolo_uuid
              AND p.status IN ('FINALIZADO', 'CANCELADO')
        SQL);

        DB::statement(<<<'SQL'
            WITH ranked AS (
                SELECT
                    pl.uuid,
                    ROW_NUMBER() OVER (
                        PARTITION BY pl.lancamento_uuid
                        ORDER BY p.created_at DESC NULLS LAST, pl.created_at DESC NULLS LAST, pl.uuid DESC
                    ) AS rn
                FROM protocolo.protocolo_lancamento pl
                JOIN protocolo.protocolo p ON p.uuid = pl.protocolo_uuid
                WHERE pl.ativo = TRUE
            )
            UPDATE protocolo.protocolo_lancamento pl
            SET ativo = FALSE,
                desvinculado_em = COALESCE(pl.desvinculado_em, now()),
                desvinculado_motivo = COALESCE(pl.desvinculado_motivo, 'deduplicacao_migracao')
            FROM ranked
            WHERE ranked.uuid = pl.uuid
              AND ranked.rn > 1
        SQL);

        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS protocolo_lancamento_lancamento_ativo_unique ON protocolo.protocolo_lancamento (lancamento_uuid) WHERE ativo = TRUE');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS protocolo.protocolo_lancamento_lancamento_ativo_unique');
        DB::statement('ALTER TABLE protocolo.protocolo DROP CONSTRAINT IF EXISTS protocolo_protocolo_cancelado_por_uuid_foreign');
        DB::statement('ALTER TABLE protocolo.protocolo_lancamento DROP COLUMN IF EXISTS desvinculado_motivo');
        DB::statement('ALTER TABLE protocolo.protocolo_lancamento DROP COLUMN IF EXISTS desvinculado_em');
        DB::statement('ALTER TABLE protocolo.protocolo_lancamento DROP COLUMN IF EXISTS ativo');
        DB::statement('ALTER TABLE protocolo.protocolo DROP COLUMN IF EXISTS chegou_em');
        DB::statement('ALTER TABLE protocolo.protocolo DROP COLUMN IF EXISTS expedido_em');
        DB::statement('ALTER TABLE protocolo.protocolo DROP COLUMN IF EXISTS triado_em');
        DB::statement('ALTER TABLE protocolo.protocolo DROP COLUMN IF EXISTS recepcionado_em');
        DB::statement('ALTER TABLE protocolo.protocolo DROP COLUMN IF EXISTS enviado_em');
        DB::statement('ALTER TABLE protocolo.protocolo DROP COLUMN IF EXISTS motivo_cancelamento');
        DB::statement('ALTER TABLE protocolo.protocolo DROP COLUMN IF EXISTS cancelado_por_uuid');
        DB::statement('ALTER TABLE protocolo.protocolo DROP COLUMN IF EXISTS cancelado_em');
    }

    private function addForeignKeyIfMissing(string $table, string $constraint, string $sql): void
    {
        if (! DB::table('information_schema.table_constraints')
            ->where('table_schema', strtok($table, '.'))
            ->where('table_name', substr(strrchr($table, '.'), 1))
            ->where('constraint_name', $constraint)
            ->exists()) {
            DB::statement($sql);
        }
    }
};
