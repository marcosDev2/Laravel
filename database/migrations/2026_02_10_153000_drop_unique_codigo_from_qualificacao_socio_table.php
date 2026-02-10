<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Support PostgreSQL: detect unique constraint on column `codigo` and drop it if present
        try {
            $rows = DB::select(
                "SELECT con.conname
                 FROM pg_constraint con
                 JOIN pg_class rel ON rel.oid = con.conrelid
                 JOIN pg_namespace nsp ON nsp.oid = rel.relnamespace
                 JOIN pg_attribute att ON att.attrelid = rel.oid AND att.attnum = ANY(con.conkey)
                 WHERE rel.relname = 'qualificacao_socio'
                   AND nsp.nspname = 'crm'
                   AND att.attname = 'codigo'
                   AND con.contype = 'u'"
            );

            foreach ($rows as $row) {
                $constraint = $row->conname;
                DB::statement("ALTER TABLE crm.qualificacao_socio DROP CONSTRAINT \"{$constraint}\"");
            }
        } catch (\Throwable $e) {
            // Fallback: try dropping the Laravel-convention index name, ignore errors
            try {
                Schema::table('crm.qualificacao_socio', function (Blueprint $table) {
                    $table->dropUnique('qualificacao_socio_codigo_unique');
                });
            } catch (\Throwable $e) {
                // Nothing we can do safely here; skip if constraint/index not present
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('crm.qualificacao_socio', function (Blueprint $table) {
            $table->unique('codigo');
        });
    }
};
