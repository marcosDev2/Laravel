<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (
            !Schema::hasTable('autorizacao.grupo_empresarial_grupo')
            || !Schema::hasTable('autorizacao.grupo_empresarial_tipo_pessoa_permitido')
        ) {
            return;
        }

        if (!Schema::hasColumn('autorizacao.grupo_empresarial_grupo', 'tipo_pessoa_permitido_uuid')) {
            Schema::table('autorizacao.grupo_empresarial_grupo', function (Blueprint $table) {
                $table->uuid('tipo_pessoa_permitido_uuid')->nullable()->after('nome');
            });
        }

        $constraintName = 'aut_grupo_emp_grupo_tipo_pessoa_fk';

        $constraintExists = DB::table('information_schema.table_constraints')
            ->where('table_schema', 'autorizacao')
            ->where('table_name', 'grupo_empresarial_grupo')
            ->where('constraint_name', $constraintName)
            ->exists();

        if ($constraintExists) {
            return;
        }

        Schema::table('autorizacao.grupo_empresarial_grupo', function (Blueprint $table) use ($constraintName) {
            $table->foreign('tipo_pessoa_permitido_uuid', $constraintName)
                ->references('uuid')
                ->on('autorizacao.grupo_empresarial_tipo_pessoa_permitido')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('autorizacao.grupo_empresarial_grupo')) {
            return;
        }

        $constraintName = 'aut_grupo_emp_grupo_tipo_pessoa_fk';

        $constraintExists = DB::table('information_schema.table_constraints')
            ->where('table_schema', 'autorizacao')
            ->where('table_name', 'grupo_empresarial_grupo')
            ->where('constraint_name', $constraintName)
            ->exists();

        if ($constraintExists) {
            Schema::table('autorizacao.grupo_empresarial_grupo', function (Blueprint $table) use ($constraintName) {
                $table->dropForeign($constraintName);
            });
        }

        if (Schema::hasColumn('autorizacao.grupo_empresarial_grupo', 'tipo_pessoa_permitido_uuid')) {
            Schema::table('autorizacao.grupo_empresarial_grupo', function (Blueprint $table) {
                $table->dropColumn('tipo_pessoa_permitido_uuid');
            });
        }
    }
};
