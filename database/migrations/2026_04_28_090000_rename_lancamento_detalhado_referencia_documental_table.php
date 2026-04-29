<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        if (Schema::hasTable('lancamento.lancamento_detalhado_referencia_documental')
            && ! Schema::hasTable('lancamento.lancamento_detalhado_documentos')) {
            DB::statement(
                'ALTER TABLE lancamento.lancamento_detalhado_referencia_documental RENAME TO lancamento_detalhado_documentos'
            );
        }

        if ($this->constraintExists('lancamento', 'lancamento_detalhado_documentos', 'lancamento_ref_documental_unique')
            && ! $this->constraintExists('lancamento', 'lancamento_detalhado_documentos', 'lancamento_detalhado_documentos_unique')) {
            DB::statement(
                'ALTER TABLE lancamento.lancamento_detalhado_documentos RENAME CONSTRAINT lancamento_ref_documental_unique TO lancamento_detalhado_documentos_unique'
            );
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        if ($this->constraintExists('lancamento', 'lancamento_detalhado_documentos', 'lancamento_detalhado_documentos_unique')
            && ! $this->constraintExists('lancamento', 'lancamento_detalhado_documentos', 'lancamento_ref_documental_unique')) {
            DB::statement(
                'ALTER TABLE lancamento.lancamento_detalhado_documentos RENAME CONSTRAINT lancamento_detalhado_documentos_unique TO lancamento_ref_documental_unique'
            );
        }

        if (Schema::hasTable('lancamento.lancamento_detalhado_documentos')
            && ! Schema::hasTable('lancamento.lancamento_detalhado_referencia_documental')) {
            DB::statement(
                'ALTER TABLE lancamento.lancamento_detalhado_documentos RENAME TO lancamento_detalhado_referencia_documental'
            );
        }
    }

    private function constraintExists(string $schema, string $table, string $constraint): bool
    {
        return DB::table('pg_constraint as c')
            ->join('pg_class as t', 't.oid', '=', 'c.conrelid')
            ->join('pg_namespace as n', 'n.oid', '=', 't.relnamespace')
            ->where('n.nspname', $schema)
            ->where('t.relname', $table)
            ->where('c.conname', $constraint)
            ->exists();
    }
};
