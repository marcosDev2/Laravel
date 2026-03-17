<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('autorizacao.grupo_empresarial')) {
            return;
        }

        if (!Schema::hasColumn('autorizacao.grupo_empresarial', 'uuid')) {
            Schema::table('autorizacao.grupo_empresarial', function (Blueprint $table) {
                $table->uuid('uuid')->nullable()->after('pessoa_uuid');
            });
        }

        DB::table('autorizacao.grupo_empresarial')
            ->whereNull('uuid')
            ->orderBy('pessoa_uuid')
            ->orderBy('grupo_empresarial_uuid')
            ->get(['pessoa_uuid', 'grupo_empresarial_uuid'])
            ->each(function (object $row): void {
                DB::table('autorizacao.grupo_empresarial')
                    ->where('pessoa_uuid', $row->pessoa_uuid)
                    ->where('grupo_empresarial_uuid', $row->grupo_empresarial_uuid)
                    ->whereNull('uuid')
                    ->update(['uuid' => (string) Str::uuid()]);
            });

        DB::statement('ALTER TABLE autorizacao.grupo_empresarial DROP CONSTRAINT IF EXISTS grupo_empresarial_pkey');

        if (!$this->hasConstraint('autorizacao', 'grupo_empresarial', 'grupo_empresarial_uuid_pessoa_uuid_unique')) {
            Schema::table('autorizacao.grupo_empresarial', function (Blueprint $table) {
                $table->unique(
                    ['grupo_empresarial_uuid', 'pessoa_uuid'],
                    'grupo_empresarial_uuid_pessoa_uuid_unique'
                );
            });
        }

        if (!$this->hasIndex('autorizacao', 'grupo_empresarial', 'grupo_empresarial_pessoa_uuid_index')) {
            Schema::table('autorizacao.grupo_empresarial', function (Blueprint $table) {
                $table->index('pessoa_uuid', 'grupo_empresarial_pessoa_uuid_index');
            });
        }

        DB::statement('ALTER TABLE autorizacao.grupo_empresarial ALTER COLUMN uuid SET NOT NULL');

        DB::statement('ALTER TABLE autorizacao.grupo_empresarial ADD PRIMARY KEY (uuid)');
    }

    public function down(): void
    {
        if (!Schema::hasTable('autorizacao.grupo_empresarial')) {
            return;
        }

        DB::statement('ALTER TABLE autorizacao.grupo_empresarial DROP CONSTRAINT IF EXISTS grupo_empresarial_pkey');

        if ($this->hasIndex('autorizacao', 'grupo_empresarial', 'grupo_empresarial_pessoa_uuid_index')) {
            Schema::table('autorizacao.grupo_empresarial', function (Blueprint $table) {
                $table->dropIndex('grupo_empresarial_pessoa_uuid_index');
            });
        }

        if ($this->hasConstraint('autorizacao', 'grupo_empresarial', 'grupo_empresarial_uuid_pessoa_uuid_unique')) {
            Schema::table('autorizacao.grupo_empresarial', function (Blueprint $table) {
                $table->dropUnique('grupo_empresarial_uuid_pessoa_uuid_unique');
            });
        }

        DB::statement('ALTER TABLE autorizacao.grupo_empresarial ADD PRIMARY KEY (pessoa_uuid)');

        if (Schema::hasColumn('autorizacao.grupo_empresarial', 'uuid')) {
            Schema::table('autorizacao.grupo_empresarial', function (Blueprint $table) {
                $table->dropColumn('uuid');
            });
        }
    }

    private function hasConstraint(string $schema, string $table, string $constraintName): bool
    {
        return DB::table('information_schema.table_constraints')
            ->where('table_schema', $schema)
            ->where('table_name', $table)
            ->where('constraint_name', $constraintName)
            ->exists();
    }

    private function hasIndex(string $schema, string $table, string $indexName): bool
    {
        return DB::table('pg_indexes')
            ->where('schemaname', $schema)
            ->where('tablename', $table)
            ->where('indexname', $indexName)
            ->exists();
    }
};
