<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lancamento.integracao_acesso_emitente')) {
            return;
        }

        if (Schema::hasColumn('lancamento.integracao_acesso_emitente', 'pessoa_uuid')
            && ! Schema::hasColumn('lancamento.integracao_acesso_emitente', 'empresa_uuid')) {
            return;
        }

        if (! Schema::hasColumn('lancamento.integracao_acesso_emitente', 'pessoa_uuid')) {
            Schema::table('lancamento.integracao_acesso_emitente', function (Blueprint $table) {
                $table->uuid('pessoa_uuid')->nullable()->after('integracao_acesso_uuid');
            });
        }

        if (Schema::hasColumn('lancamento.integracao_acesso_emitente', 'empresa_uuid')) {
            DB::statement(<<<'SQL'
                UPDATE lancamento.integracao_acesso_emitente AS iae
                SET pessoa_uuid = emp.pessoa_uuid
                FROM crm.empresa AS emp
                WHERE emp.uuid = iae.empresa_uuid
                    AND iae.pessoa_uuid IS NULL
            SQL);

            $this->dropForeignKeyByColumn('lancamento', 'integracao_acesso_emitente', 'empresa_uuid');
            $this->dropUniqueIfExists('lancamento', 'integracao_acesso_emitente', 'integracao_acesso_emitente_unique');

            Schema::table('lancamento.integracao_acesso_emitente', function (Blueprint $table) {
                $table->dropColumn('empresa_uuid');
            });
        }

        DB::statement('ALTER TABLE lancamento.integracao_acesso_emitente ALTER COLUMN pessoa_uuid SET NOT NULL');

        if (! $this->hasConstraint('lancamento', 'integracao_acesso_emitente', 'integracao_acesso_emitente_pessoa_uuid_foreign')) {
            Schema::table('lancamento.integracao_acesso_emitente', function (Blueprint $table) {
                $table->foreign('pessoa_uuid')
                    ->references('pessoa_uuid')
                    ->on('crm.empresa')
                    ->cascadeOnDelete();
            });
        }

        if (! $this->hasConstraint('lancamento', 'integracao_acesso_emitente', 'integracao_acesso_emitente_unique')) {
            Schema::table('lancamento.integracao_acesso_emitente', function (Blueprint $table) {
                $table->unique(
                    ['integracao_acesso_uuid', 'pessoa_uuid'],
                    'integracao_acesso_emitente_unique'
                );
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('lancamento.integracao_acesso_emitente')) {
            return;
        }

        if (Schema::hasColumn('lancamento.integracao_acesso_emitente', 'empresa_uuid')
            && ! Schema::hasColumn('lancamento.integracao_acesso_emitente', 'pessoa_uuid')) {
            return;
        }

        if (! Schema::hasColumn('lancamento.integracao_acesso_emitente', 'empresa_uuid')) {
            Schema::table('lancamento.integracao_acesso_emitente', function (Blueprint $table) {
                $table->uuid('empresa_uuid')->nullable()->after('integracao_acesso_uuid');
            });
        }

        if (Schema::hasColumn('lancamento.integracao_acesso_emitente', 'pessoa_uuid')) {
            DB::statement(<<<'SQL'
                UPDATE lancamento.integracao_acesso_emitente AS iae
                SET empresa_uuid = emp.uuid
                FROM crm.empresa AS emp
                WHERE emp.pessoa_uuid = iae.pessoa_uuid
                    AND iae.empresa_uuid IS NULL
            SQL);

            $this->dropForeignKeyByColumn('lancamento', 'integracao_acesso_emitente', 'pessoa_uuid');
            $this->dropUniqueIfExists('lancamento', 'integracao_acesso_emitente', 'integracao_acesso_emitente_unique');

            Schema::table('lancamento.integracao_acesso_emitente', function (Blueprint $table) {
                $table->dropColumn('pessoa_uuid');
            });
        }

        DB::statement('ALTER TABLE lancamento.integracao_acesso_emitente ALTER COLUMN empresa_uuid SET NOT NULL');

        if (! $this->hasConstraint('lancamento', 'integracao_acesso_emitente', 'integracao_acesso_emitente_empresa_uuid_foreign')) {
            Schema::table('lancamento.integracao_acesso_emitente', function (Blueprint $table) {
                $table->foreign('empresa_uuid')
                    ->references('uuid')
                    ->on('crm.empresa')
                    ->cascadeOnDelete();
            });
        }

        if (! $this->hasConstraint('lancamento', 'integracao_acesso_emitente', 'integracao_acesso_emitente_unique')) {
            Schema::table('lancamento.integracao_acesso_emitente', function (Blueprint $table) {
                $table->unique(
                    ['integracao_acesso_uuid', 'empresa_uuid'],
                    'integracao_acesso_emitente_unique'
                );
            });
        }
    }

    private function dropForeignKeyByColumn(string $schema, string $table, string $column): void
    {
        $constraintName = DB::table('information_schema.table_constraints as tc')
            ->join('information_schema.key_column_usage as kcu', function ($join): void {
                $join->on('tc.constraint_name', '=', 'kcu.constraint_name')
                    ->on('tc.table_schema', '=', 'kcu.table_schema')
                    ->on('tc.table_name', '=', 'kcu.table_name');
            })
            ->where('tc.constraint_type', 'FOREIGN KEY')
            ->where('tc.table_schema', $schema)
            ->where('tc.table_name', $table)
            ->where('kcu.column_name', $column)
            ->value('tc.constraint_name');

        if ($constraintName !== null) {
            DB::statement(sprintf(
                'ALTER TABLE %s.%s DROP CONSTRAINT %s',
                $schema,
                $table,
                $constraintName
            ));
        }
    }

    private function dropUniqueIfExists(string $schema, string $table, string $constraintName): void
    {
        if ($this->hasConstraint($schema, $table, $constraintName)) {
            DB::statement(sprintf(
                'ALTER TABLE %s.%s DROP CONSTRAINT %s',
                $schema,
                $table,
                $constraintName
            ));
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
};
