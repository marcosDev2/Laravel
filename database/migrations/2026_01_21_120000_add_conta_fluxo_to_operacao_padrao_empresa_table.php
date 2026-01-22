<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('controladoria.operacao_padrao_empresa', function (Blueprint $table) {
            $table->unsignedBigInteger('conta_fluxo_id')->nullable()->after('historico_conta_credito_id');

            $table->foreign('conta_fluxo_id')
                ->references('id')
                ->on('controladoria.plano_de_contas')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('controladoria.operacao_padrao_empresa', function (Blueprint $table) {
            $table->dropForeign(['conta_fluxo_id']);
            $table->dropColumn('conta_fluxo_id');
        });
    }
};
