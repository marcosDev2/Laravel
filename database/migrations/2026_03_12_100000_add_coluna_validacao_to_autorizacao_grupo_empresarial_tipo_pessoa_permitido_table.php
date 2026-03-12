<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private const TABLE = 'autorizacao.grupo_empresarial_tipo_pessoa_permitido';
    private const UNIQUE_CONSTRAINT = 'aut_grupo_emp_tipo_pessoa_coluna_uk';

    /**
     * @var array<string, string>
     */
    private array $legacyMappings = [
        'transportadora' => 'transportadora',
        'posto' => 'posto',
        'empresa' => 'empresa',
    ];

    public function up(): void
    {
        if (!Schema::hasTable(self::TABLE)) {
            return;
        }

        if (!$this->columnExists('coluna_validacao')) {
            Schema::table(self::TABLE, function (Blueprint $table) {
                $table->string('coluna_validacao', 100)->nullable()->after('descricao');
            });
        }

        foreach ($this->legacyMappings as $tipo => $colunaValidacao) {
            DB::table(self::TABLE)
                ->where('tipo', $tipo)
                ->whereNull('coluna_validacao')
                ->update([
                    'coluna_validacao' => $colunaValidacao,
                    'updated_at' => now(),
                ]);
        }

        $tiposSemMapeamento = DB::table(self::TABLE)
            ->whereNull('coluna_validacao')
            ->pluck('tipo')
            ->all();

        if (!empty($tiposSemMapeamento)) {
            $tipos = implode(', ', $tiposSemMapeamento);
            throw new RuntimeException(
                "Existem tipos sem coluna_validacao definida em autorizacao.grupo_empresarial_tipo_pessoa_permitido: {$tipos}."
            );
        }

        $tiposComColunaInvalida = DB::table(self::TABLE)
            ->select('tipo', 'coluna_validacao')
            ->get()
            ->filter(fn(object $row): bool => !$this->isPessoaBooleanColumn((string) $row->coluna_validacao))
            ->map(fn(object $row): string => "{$row->tipo}={$row->coluna_validacao}")
            ->values()
            ->all();

        if (!empty($tiposComColunaInvalida)) {
            $tipos = implode(', ', $tiposComColunaInvalida);
            throw new RuntimeException(
                "Existem tipos com coluna_validacao invalida em crm.pessoa: {$tipos}."
            );
        }

        if (!$this->constraintExists(self::UNIQUE_CONSTRAINT)) {
            Schema::table(self::TABLE, function (Blueprint $table) {
                $table->unique('coluna_validacao', self::UNIQUE_CONSTRAINT);
            });
        }

        DB::statement(
            'ALTER TABLE autorizacao.grupo_empresarial_tipo_pessoa_permitido ALTER COLUMN coluna_validacao SET NOT NULL'
        );
    }

    public function down(): void
    {
        if (!Schema::hasTable(self::TABLE)) {
            return;
        }

        if ($this->constraintExists(self::UNIQUE_CONSTRAINT)) {
            Schema::table(self::TABLE, function (Blueprint $table) {
                $table->dropUnique(self::UNIQUE_CONSTRAINT);
            });
        }

        if ($this->columnExists('coluna_validacao')) {
            Schema::table(self::TABLE, function (Blueprint $table) {
                $table->dropColumn('coluna_validacao');
            });
        }
    }

    private function columnExists(string $columnName): bool
    {
        return DB::table('information_schema.columns')
            ->where('table_schema', 'autorizacao')
            ->where('table_name', 'grupo_empresarial_tipo_pessoa_permitido')
            ->where('column_name', $columnName)
            ->exists();
    }

    private function constraintExists(string $constraintName): bool
    {
        return DB::table('information_schema.table_constraints')
            ->where('table_schema', 'autorizacao')
            ->where('table_name', 'grupo_empresarial_tipo_pessoa_permitido')
            ->where('constraint_name', $constraintName)
            ->exists();
    }

    private function isPessoaBooleanColumn(string $columnName): bool
    {
        return DB::table('information_schema.columns')
            ->where('table_schema', 'crm')
            ->where('table_name', 'pessoa')
            ->where('column_name', $columnName)
            ->where('data_type', 'boolean')
            ->exists();
    }
};
