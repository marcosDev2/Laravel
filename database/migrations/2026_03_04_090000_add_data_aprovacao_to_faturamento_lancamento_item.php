<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('faturamento.lancamento_item', function (Blueprint $table) {
            $table->timestamp('data_aprovacao')->nullable()->after('lancamento_status');
        });
    }

    public function down(): void
    {
        Schema::table('faturamento.lancamento_item', function (Blueprint $table) {
            $table->dropColumn('data_aprovacao');
        });
    }
};
