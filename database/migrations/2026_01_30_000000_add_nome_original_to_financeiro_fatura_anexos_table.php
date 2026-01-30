<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('controladoria.financeiro_fatura_anexos', function (Blueprint $table) {
            $table->string('nome_original')->nullable()->after('documento');
        });
    }

    public function down(): void
    {
        Schema::table('controladoria.financeiro_fatura_anexos', function (Blueprint $table) {
            $table->dropColumn('nome_original');
        });
    }
};
