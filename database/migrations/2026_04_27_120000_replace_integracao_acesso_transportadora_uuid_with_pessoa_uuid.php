<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lancamento.integracao_acesso')) {
            return;
        }

        if (Schema::hasColumn('lancamento.integracao_acesso', 'transportadora_uuid')) {
            $this->dropForeignKeyByColumn('lancamento', 'integracao_acesso', 'transportadora_uuid');
            $this->dropConstraintIfExists('lancamento', 'integracao_acesso', 'integracao_acesso_transportadora_produto_unique');

            DB::statement('ALTER TABLE lancamento.integracao_acesso RENAME COLUMN transportadora_uuid TO pessoa_uuid');
        }

        if (! $this->hasForeignKeyOnColumn('lancamento', 'integracao_acesso', 'pessoa_uuid')) {
            Schema::table('lancamento.integracao_acesso', function (Blueprint $table) {
                $table->foreign('pessoa_uuid', 'integracao_acesso_pessoa_uuid_foreign')
                    ->references('pessoa_uuid')
                    ->on('crm.transportadora')
                    ->restrictOnDelete();
            });
        }

        if (! $this->hasConstraint('lancamento', 'integracao_acesso', 'integracao_acesso_pessoa_produto_unique')) {
            Schema::table('lancamento.integracao_acesso', function (Blueprint $table) {
                $table->unique(['pessoa_uuid', 'produto_uuid'], 'integracao_acesso_pessoa_produto_unique');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('lancamento.integracao_acesso')) {
            return;
        }

        $this->dropForeignKeyByColumn('lancamento', 'integracao_acesso', 'pessoa_uuid');
        $this->dropConstraintIfExists('lancamento', 'integracao_acesso', 'integracao_acesso_pessoa_produto_unique');

        if (Schema::hasColumn('lancamento.integracao_acesso', 'pessoa_uuid')) {
            DB::statement('ALTER TABLE lancamento.integracao_acesso RENAME COLUMN pessoa_uuid TO transportadora_uuid');
        }

        if (! $this->hasForeignKeyOnColumn('lancamento', 'integracao_acesso', 'transportadora_uuid')) {
            Schema::table('lancamento.integracao_acesso', function (Blueprint $table) {
                $table->foreign('transportadora_uuid', 'integracao_acesso_transportadora_uuid_foreign')
                    ->references('pessoa_uuid')
                    ->on('crm.transportadora')
                    ->restrictOnDelete();
            });
        }

        if (! $this->hasConstraint('lancamento', 'integracao_acesso', 'integracao_acesso_transportadora_produto_unique')) {
            Schema::table('lancamento.integracao_acesso', function (Blueprint $table) {
                $table->unique(['transportadora_uuid', 'produto_uuid'], 'integracao_acesso_transportadora_produto_unique');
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

        if (is_string($constraintName) && $constraintName !== '') {
            DB::statement(sprintf(
                'ALTER TABLE %s.%s DROP CONSTRAINT %s',
                $schema,
                $table,
                $constraintName
            ));
        }
    }

    private function dropConstraintIfExists(string $schema, string $table, string $constraintName): void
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

    private function hasForeignKeyOnColumn(string $schema, string $table, string $column): bool
    {
        return DB::table('information_schema.table_constraints as tc')
            ->join('information_schema.key_column_usage as kcu', function ($join): void {
                $join->on('tc.constraint_name', '=', 'kcu.constraint_name')
                    ->on('tc.table_schema', '=', 'kcu.table_schema')
                    ->on('tc.table_name', '=', 'kcu.table_name');
            })
            ->where('tc.constraint_type', 'FOREIGN KEY')
            ->where('tc.table_schema', $schema)
            ->where('tc.table_name', $table)
            ->where('kcu.column_name', $column)
            ->exists();
    }
};
