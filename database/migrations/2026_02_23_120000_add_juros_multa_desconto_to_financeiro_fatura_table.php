<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('controladoria.financeiro_fatura', function (Blueprint $table) {
            $table->decimal('juros', 10, 2)->nullable()->after('valor_baixa');
            $table->decimal('multa', 10, 2)->nullable()->after('juros');
            $table->decimal('desconto', 10, 2)->nullable()->after('multa');
        });
    }

    public function down(): void
    {
        Schema::table('controladoria.financeiro_fatura', function (Blueprint $table) {
            $table->dropColumn(['juros', 'multa', 'desconto']);
        });
    }
};
