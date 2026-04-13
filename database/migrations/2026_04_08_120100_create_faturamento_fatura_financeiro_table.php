<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faturamento.fatura_financeiro', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('fatura_uuid');
            $table->uuid('financeiro_fatura_uuid');
            $table->timestamps();

            $table->foreign('fatura_uuid', 'fat_fat_fin_fatura_fk')
                ->references('uuid')
                ->on('faturamento.fatura')
                ->cascadeOnDelete();
            $table->foreign('financeiro_fatura_uuid', 'fat_fat_fin_financeiro_fk')
                ->references('uuid')
                ->on('controladoria.financeiro_fatura')
                ->cascadeOnDelete();

            $table->unique('financeiro_fatura_uuid', 'fat_fat_fin_financeiro_unique');
            $table->unique(['fatura_uuid', 'financeiro_fatura_uuid'], 'fat_fat_fin_pair_unique');
            $table->index('fatura_uuid', 'fat_fat_fin_fatura_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faturamento.fatura_financeiro');
    }
};
