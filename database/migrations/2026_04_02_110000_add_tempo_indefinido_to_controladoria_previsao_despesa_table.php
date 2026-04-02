<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('controladoria.previsao_despesa', function (Blueprint $table) {
            $table->boolean('tempo_indefinido')->default(false)->after('data_inicial_vencimento');
        });
    }

    public function down(): void
    {
        Schema::table('controladoria.previsao_despesa', function (Blueprint $table) {
            $table->dropColumn('tempo_indefinido');
        });
    }
};
