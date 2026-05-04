<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const SEQUENCE = 'lancamento.lancamento_numero_unico_seq';
    private const UNIQUE_INDEX = 'lancamento_numero_unico_unique';

    public function up(): void
    {
        DB::statement(sprintf('CREATE SEQUENCE IF NOT EXISTS %s START 1', self::SEQUENCE));

        if (Schema::hasTable('lancamento.lancamento')
            && ! Schema::hasColumn('lancamento.lancamento', 'numero_unico')) {
            Schema::table('lancamento.lancamento', function (Blueprint $table): void {
                $table->unsignedBigInteger('numero_unico')->nullable()->after('uuid');
            });
        }

        if (Schema::hasTable('lancamento.lancamento')
            && Schema::hasColumn('lancamento.lancamento', 'numero_unico')) {
            DB::statement(sprintf(
                "UPDATE lancamento.lancamento SET numero_unico = nextval('%s') WHERE numero_unico IS NULL",
                self::SEQUENCE
            ));

            DB::statement(sprintf(
                "SELECT setval('%s', COALESCE((SELECT MAX(numero_unico) FROM lancamento.lancamento), 0) + 1, false)",
                self::SEQUENCE
            ));

            DB::statement(sprintf(
                "ALTER TABLE lancamento.lancamento ALTER COLUMN numero_unico SET DEFAULT nextval('%s')",
                self::SEQUENCE
            ));
            DB::statement('ALTER TABLE lancamento.lancamento ALTER COLUMN numero_unico SET NOT NULL');
            DB::statement(sprintf(
                'CREATE UNIQUE INDEX IF NOT EXISTS %s ON lancamento.lancamento (numero_unico)',
                self::UNIQUE_INDEX
            ));
        }

        if (! Schema::hasTable('lancamento.lancamento_detalhado_contratante')) {
            Schema::create('lancamento.lancamento_detalhado_contratante', function (Blueprint $table): void {
                $table->uuid('lancamento_uuid')->primary();
                $table->uuid('pessoa_uuid_transportadora');
                $table->timestamps();

                $table->foreign('lancamento_uuid')
                    ->references('uuid')
                    ->on('lancamento.lancamento')
                    ->cascadeOnDelete();

                $table->foreign('pessoa_uuid_transportadora')
                    ->references('pessoa_uuid')
                    ->on('crm.transportadora')
                    ->restrictOnDelete();
            });
        }

        if (Schema::hasTable('lancamento.lancamento_integracao')) {
            foreach (['contratante_transportadora_uuid', 'contratante_rntrc', 'numero_integracao', 'numero_base_integracao'] as $column) {
                if ($column === 'contratante_transportadora_uuid'
                    && Schema::hasColumn('lancamento.lancamento_integracao', $column)) {
                    $this->dropForeignKeyByColumn('lancamento', 'lancamento_integracao', $column);
                }

                if (Schema::hasColumn('lancamento.lancamento_integracao', $column)) {
                    Schema::table('lancamento.lancamento_integracao', function (Blueprint $table) use ($column): void {
                        $table->dropColumn($column);
                    });
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lancamento.lancamento_detalhado_contratante');

        if (Schema::hasTable('lancamento.lancamento_integracao')) {
            if (! Schema::hasColumn('lancamento.lancamento_integracao', 'contratante_transportadora_uuid')) {
                Schema::table('lancamento.lancamento_integracao', function (Blueprint $table): void {
                    $table->uuid('contratante_transportadora_uuid')->nullable();

                    $table->foreign('contratante_transportadora_uuid')
                        ->references('pessoa_uuid')
                        ->on('crm.transportadora')
                        ->nullOnDelete();
                });
            }

            foreach ([
                'contratante_rntrc' => fn (Blueprint $table) => $table->string('contratante_rntrc', 20)->nullable(),
                'numero_integracao' => fn (Blueprint $table) => $table->string('numero_integracao', 60)->nullable(),
                'numero_base_integracao' => fn (Blueprint $table) => $table->string('numero_base_integracao', 60)->nullable(),
            ] as $column => $definition) {
                if (! Schema::hasColumn('lancamento.lancamento_integracao', $column)) {
                    Schema::table('lancamento.lancamento_integracao', function (Blueprint $table) use ($definition): void {
                        $definition($table);
                    });
                }
            }
        }

        if (Schema::hasTable('lancamento.lancamento')
            && Schema::hasColumn('lancamento.lancamento', 'numero_unico')) {
            DB::statement(sprintf('DROP INDEX IF EXISTS lancamento.%s', self::UNIQUE_INDEX));
            DB::statement('ALTER TABLE lancamento.lancamento ALTER COLUMN numero_unico DROP DEFAULT');

            Schema::table('lancamento.lancamento', function (Blueprint $table): void {
                $table->dropColumn('numero_unico');
            });
        }

        DB::statement(sprintf('DROP SEQUENCE IF EXISTS %s', self::SEQUENCE));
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
