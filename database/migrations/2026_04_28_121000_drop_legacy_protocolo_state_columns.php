<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE protocolo.protocolo DROP COLUMN IF EXISTS recepcao');
        DB::statement('ALTER TABLE protocolo.protocolo DROP COLUMN IF EXISTS data_recepcao');
        DB::statement('ALTER TABLE protocolo.protocolo DROP COLUMN IF EXISTS pre_triagem');
        DB::statement('ALTER TABLE protocolo.protocolo DROP COLUMN IF EXISTS triagem');
        DB::statement('ALTER TABLE protocolo.protocolo DROP COLUMN IF EXISTS data_triagem');
        DB::statement('ALTER TABLE protocolo.protocolo DROP COLUMN IF EXISTS expedicao');
        DB::statement('ALTER TABLE protocolo.protocolo DROP COLUMN IF EXISTS data_expedicao');
        DB::statement('ALTER TABLE protocolo.protocolo DROP COLUMN IF EXISTS despacho');
        DB::statement('ALTER TABLE protocolo.protocolo DROP COLUMN IF EXISTS data_despacho');
        DB::statement('ALTER TABLE protocolo.protocolo DROP COLUMN IF EXISTS cancelado');
        DB::statement('ALTER TABLE protocolo.protocolo DROP COLUMN IF EXISTS finalizado');
        DB::statement('ALTER TABLE protocolo.protocolo DROP COLUMN IF EXISTS concluido_em');
        DB::statement('ALTER TABLE protocolo.protocolo DROP COLUMN IF EXISTS chegada_em');
        DB::statement('ALTER TABLE protocolo.protocolo DROP COLUMN IF EXISTS observacao');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE protocolo.protocolo ADD COLUMN IF NOT EXISTS recepcao BOOLEAN NOT NULL DEFAULT FALSE');
        DB::statement('ALTER TABLE protocolo.protocolo ADD COLUMN IF NOT EXISTS data_recepcao TIMESTAMP WITHOUT TIME ZONE NULL');
        DB::statement('ALTER TABLE protocolo.protocolo ADD COLUMN IF NOT EXISTS pre_triagem BOOLEAN NOT NULL DEFAULT FALSE');
        DB::statement('ALTER TABLE protocolo.protocolo ADD COLUMN IF NOT EXISTS triagem BOOLEAN NOT NULL DEFAULT FALSE');
        DB::statement('ALTER TABLE protocolo.protocolo ADD COLUMN IF NOT EXISTS data_triagem TIMESTAMP WITHOUT TIME ZONE NULL');
        DB::statement('ALTER TABLE protocolo.protocolo ADD COLUMN IF NOT EXISTS expedicao BOOLEAN NOT NULL DEFAULT FALSE');
        DB::statement('ALTER TABLE protocolo.protocolo ADD COLUMN IF NOT EXISTS data_expedicao TIMESTAMP WITHOUT TIME ZONE NULL');
        DB::statement('ALTER TABLE protocolo.protocolo ADD COLUMN IF NOT EXISTS despacho BOOLEAN NOT NULL DEFAULT FALSE');
        DB::statement('ALTER TABLE protocolo.protocolo ADD COLUMN IF NOT EXISTS data_despacho TIMESTAMP WITHOUT TIME ZONE NULL');
        DB::statement('ALTER TABLE protocolo.protocolo ADD COLUMN IF NOT EXISTS cancelado BOOLEAN NOT NULL DEFAULT FALSE');
        DB::statement('ALTER TABLE protocolo.protocolo ADD COLUMN IF NOT EXISTS finalizado BOOLEAN NOT NULL DEFAULT FALSE');
        DB::statement('ALTER TABLE protocolo.protocolo ADD COLUMN IF NOT EXISTS concluido_em TIMESTAMP WITHOUT TIME ZONE NULL');
        DB::statement('ALTER TABLE protocolo.protocolo ADD COLUMN IF NOT EXISTS chegada_em TIMESTAMP WITHOUT TIME ZONE NULL');
        DB::statement('ALTER TABLE protocolo.protocolo ADD COLUMN IF NOT EXISTS observacao TEXT NULL');

        DB::statement("UPDATE protocolo.protocolo SET cancelado = TRUE WHERE status = 'CANCELADO'");
        DB::statement("UPDATE protocolo.protocolo SET finalizado = TRUE WHERE status = 'FINALIZADO'");
        DB::statement("UPDATE protocolo.protocolo SET pre_triagem = TRUE WHERE status = 'PRE_TRIAGEM'");
        DB::statement("UPDATE protocolo.protocolo SET triagem = TRUE WHERE status = 'TRIAGEM'");
        DB::statement("UPDATE protocolo.protocolo SET expedicao = TRUE WHERE status IN ('PRE_EXPEDICAO', 'EXPEDICAO', 'CHEGOU')");
        DB::statement("UPDATE protocolo.protocolo SET recepcao = TRUE WHERE status = 'RECEPCIONADO'");
        DB::statement('UPDATE protocolo.protocolo SET data_recepcao = recepcionado_em WHERE recepcionado_em IS NOT NULL');
        DB::statement('UPDATE protocolo.protocolo SET data_triagem = triado_em WHERE triado_em IS NOT NULL');
        DB::statement('UPDATE protocolo.protocolo SET data_expedicao = expedido_em WHERE expedido_em IS NOT NULL');
        DB::statement('UPDATE protocolo.protocolo SET chegada_em = chegou_em WHERE chegou_em IS NOT NULL');
        DB::statement('UPDATE protocolo.protocolo SET concluido_em = finalizado_em WHERE finalizado_em IS NOT NULL');
    }
};
