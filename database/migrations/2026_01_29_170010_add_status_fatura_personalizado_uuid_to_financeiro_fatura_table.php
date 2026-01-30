<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('controladoria.financeiro_fatura', function (Blueprint $table) {
            $table->uuid('status_fatura_personalizado_uuid')->nullable()->after('conta_fluxo_uuid');

            $table->foreign('status_fatura_personalizado_uuid')
                ->references('uuid')
                ->on('controladoria.status_fatura_personalizado')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('controladoria.financeiro_fatura', function (Blueprint $table) {
            $table->dropForeign(['status_fatura_personalizado_uuid']);
            $table->dropColumn('status_fatura_personalizado_uuid');
        });
    }
};
