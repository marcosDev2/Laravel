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
        if (!Schema::hasTable('autorizacao.grupo_empresarial')) {
            return;
        }

        $constraintName = 'grupo_empresarial_pessoa_uuid_foreign';

        $constraintExists = DB::table('information_schema.table_constraints')
            ->where('table_schema', 'autorizacao')
            ->where('table_name', 'grupo_empresarial')
            ->where('constraint_name', $constraintName)
            ->exists();

        if ($constraintExists) {
            return;
        }

        $orphanExists = DB::table('autorizacao.grupo_empresarial as ge')
            ->leftJoin('crm.pessoa as p', 'p.uuid', '=', 'ge.pessoa_uuid')
            ->whereNull('p.uuid')
            ->exists();

        if ($orphanExists) {
            throw new \RuntimeException(
                'Existem registros em autorizacao.grupo_empresarial com pessoa_uuid sem correspondencia em crm.pessoa.'
            );
        }

        Schema::table('autorizacao.grupo_empresarial', function (Blueprint $table) use ($constraintName) {
            $table->foreign('pessoa_uuid', $constraintName)
                ->references('uuid')
                ->on('crm.pessoa')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('autorizacao.grupo_empresarial')) {
            return;
        }

        $constraintName = 'grupo_empresarial_pessoa_uuid_foreign';

        $constraintExists = DB::table('information_schema.table_constraints')
            ->where('table_schema', 'autorizacao')
            ->where('table_name', 'grupo_empresarial')
            ->where('constraint_name', $constraintName)
            ->exists();

        if (!$constraintExists) {
            return;
        }

        Schema::table('autorizacao.grupo_empresarial', function (Blueprint $table) use ($constraintName) {
            $table->dropForeign($constraintName);
        });
    }
};
