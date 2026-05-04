<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('lancamento.lancamento_integracao')
            && Schema::hasColumn('lancamento.lancamento_integracao', 'integracao_acesso_uuid')) {
            $this->dropForeignKeyByColumn('lancamento', 'lancamento_integracao', 'integracao_acesso_uuid');

            Schema::table('lancamento.lancamento_integracao', function (Blueprint $table): void {
                $table->dropColumn('integracao_acesso_uuid');
            });
        }

        Schema::dropIfExists('lancamento.integracao_acesso_emitente');
        Schema::dropIfExists('lancamento.integracao_acesso');
    }

    public function down(): void
    {
        if (! Schema::hasTable('lancamento.integracao_acesso')) {
            Schema::create('lancamento.integracao_acesso', function (Blueprint $table): void {
                $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
                $table->uuid('pessoa_uuid');
                $table->uuid('produto_uuid');
                $table->boolean('ativo')->default(true);
                $table->jsonb('parametros')->default(DB::raw("'{}'::jsonb"));
                $table->timestamps();

                $table->foreign('pessoa_uuid', 'integracao_acesso_pessoa_uuid_foreign')
                    ->references('pessoa_uuid')
                    ->on('crm.transportadora')
                    ->restrictOnDelete();

                $table->foreign('produto_uuid')
                    ->references('uuid')
                    ->on('comercial.produto_servicos')
                    ->restrictOnDelete();

                $table->unique(['pessoa_uuid', 'produto_uuid'], 'integracao_acesso_pessoa_produto_unique');
            });
        }

        if (! Schema::hasTable('lancamento.integracao_acesso_emitente')) {
            Schema::create('lancamento.integracao_acesso_emitente', function (Blueprint $table): void {
                $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
                $table->uuid('integracao_acesso_uuid');
                $table->uuid('pessoa_uuid');
                $table->timestamps();

                $table->foreign('integracao_acesso_uuid')
                    ->references('uuid')
                    ->on('lancamento.integracao_acesso')
                    ->cascadeOnDelete();

                $table->foreign('pessoa_uuid')
                    ->references('pessoa_uuid')
                    ->on('crm.empresa')
                    ->cascadeOnDelete();

                $table->unique(
                    ['integracao_acesso_uuid', 'pessoa_uuid'],
                    'integracao_acesso_emitente_unique'
                );
            });
        }

        if (Schema::hasTable('lancamento.lancamento_integracao')
            && ! Schema::hasColumn('lancamento.lancamento_integracao', 'integracao_acesso_uuid')) {
            Schema::table('lancamento.lancamento_integracao', function (Blueprint $table): void {
                $table->uuid('integracao_acesso_uuid')->nullable();

                $table->foreign('integracao_acesso_uuid')
                    ->references('uuid')
                    ->on('lancamento.integracao_acesso')
                    ->nullOnDelete();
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
};
