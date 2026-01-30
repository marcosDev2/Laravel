<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('controladoria.financeiro_fatura_anotacoes', function (Blueprint $table) {
            if (Schema::hasColumn('controladoria.financeiro_fatura_anotacoes', 'data_anotacao')) {
                $table->dropColumn('data_anotacao');
            }
        });
    }

    public function down(): void
    {
        Schema::table('controladoria.financeiro_fatura_anotacoes', function (Blueprint $table) {
            if (! Schema::hasColumn('controladoria.financeiro_fatura_anotacoes', 'data_anotacao')) {
                $table->date('data_anotacao')->nullable()->after('documento');
            }
        });
    }
};
