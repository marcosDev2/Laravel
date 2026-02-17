<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('controladoria.financeiro_categoria', function (Blueprint $table) {
            $table->uuid('historico_uuid')->nullable()->after('uuid');
            $table->boolean('ativo')->default(true)->after('tipo');
            $table->softDeletes();

            $table->foreign('historico_uuid')
                ->references('uuid')
                ->on('controladoria.historico')
                ->nullOnDelete();

            DB::statement('CREATE UNIQUE INDEX controladoria_financeiro_categoria_historico_uuid_unique ON controladoria.financeiro_categoria (historico_uuid) WHERE deleted_at IS NULL AND historico_uuid IS NOT NULL');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('controladoria.financeiro_categoria', function (Blueprint $table) {
            DB::statement('DROP INDEX IF EXISTS controladoria_financeiro_categoria_historico_uuid_unique');
            $table->dropForeign(['historico_uuid']);

            $table->dropColumn(['historico_uuid', 'ativo']);
            $table->dropSoftDeletes();
        });
    }
};
