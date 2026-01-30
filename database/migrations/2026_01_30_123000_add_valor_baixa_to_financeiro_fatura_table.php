<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('controladoria.financeiro_fatura', function (Blueprint $table) {
            $table->decimal('valor_baixa', 15, 2)->nullable()->after('data_baixa');
        });
    }

    public function down(): void
    {
        Schema::table('controladoria.financeiro_fatura', function (Blueprint $table) {
            $table->dropColumn('valor_baixa');
        });
    }
};
