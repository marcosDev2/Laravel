<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (
            !Schema::hasTable('autorizacao.permissao_grupo')
            || !Schema::hasTable('autorizacao.grupo_empresarial_tipo_pessoa_permitido')
        ) {
            return;
        }

        if (!Schema::hasColumn('autorizacao.permissao_grupo', 'tipo_pessoa_permitido_uuid')) {
            Schema::table('autorizacao.permissao_grupo', function (Blueprint $table): void {
                $table->uuid('tipo_pessoa_permitido_uuid')->nullable()->after('grupo_nome');
            });
        }

        $constraintName = 'aut_permissao_grupo_tipo_pessoa_fk';

        $constraintExists = DB::table('information_schema.table_constraints')
            ->where('table_schema', 'autorizacao')
            ->where('table_name', 'permissao_grupo')
            ->where('constraint_name', $constraintName)
            ->exists();

        if ($constraintExists) {
            return;
        }

        Schema::table('autorizacao.permissao_grupo', function (Blueprint $table) use ($constraintName): void {
            $table->foreign('tipo_pessoa_permitido_uuid', $constraintName)
                ->references('uuid')
                ->on('autorizacao.grupo_empresarial_tipo_pessoa_permitido')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('autorizacao.permissao_grupo')) {
            return;
        }

        $constraintName = 'aut_permissao_grupo_tipo_pessoa_fk';

        $constraintExists = DB::table('information_schema.table_constraints')
            ->where('table_schema', 'autorizacao')
            ->where('table_name', 'permissao_grupo')
            ->where('constraint_name', $constraintName)
            ->exists();

        if ($constraintExists) {
            Schema::table('autorizacao.permissao_grupo', function (Blueprint $table) use ($constraintName): void {
                $table->dropForeign($constraintName);
            });
        }

        if (Schema::hasColumn('autorizacao.permissao_grupo', 'tipo_pessoa_permitido_uuid')) {
            Schema::table('autorizacao.permissao_grupo', function (Blueprint $table): void {
                $table->dropColumn('tipo_pessoa_permitido_uuid');
            });
        }
    }
};
