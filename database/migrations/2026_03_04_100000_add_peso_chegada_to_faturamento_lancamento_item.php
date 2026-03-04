<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('faturamento.lancamento_item', function (Blueprint $table) {
            $table->decimal('peso_chegada', 15, 3)->nullable()->after('data');
        });
    }

    public function down(): void
    {
        Schema::table('faturamento.lancamento_item', function (Blueprint $table) {
            $table->dropColumn('peso_chegada');
        });
    }
};
