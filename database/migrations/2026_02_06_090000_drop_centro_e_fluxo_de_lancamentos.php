<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('controladoria.lancamento', 'centro_custo_uuid')) {
            Schema::table('controladoria.lancamento', function (Blueprint $table) {
                $table->dropForeign(['centro_custo_uuid']);
                $table->dropColumn('centro_custo_uuid');
            });
        }

        if (Schema::hasColumn('controladoria.lancamento_detalhado', 'conta_fluxo_uuid')) {
            Schema::table('controladoria.lancamento_detalhado', function (Blueprint $table) {
                $table->dropForeign(['conta_fluxo_uuid']);
                $table->dropColumn('conta_fluxo_uuid');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('controladoria.lancamento', 'centro_custo_uuid')) {
            Schema::table('controladoria.lancamento', function (Blueprint $table) {
                $table->uuid('centro_custo_uuid')->nullable();

                $table->foreign('centro_custo_uuid')
                    ->references('uuid')
                    ->on('controladoria.centro_de_custo')
                    ->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('controladoria.lancamento_detalhado', 'conta_fluxo_uuid')) {
            Schema::table('controladoria.lancamento_detalhado', function (Blueprint $table) {
                $table->uuid('conta_fluxo_uuid')->nullable();

                $table->foreign('conta_fluxo_uuid')
                    ->references('uuid')
                    ->on('controladoria.plano_de_contas')
                    ->nullOnDelete();
            });
        }
    }
};
