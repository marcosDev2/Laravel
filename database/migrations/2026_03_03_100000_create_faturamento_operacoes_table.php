<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('faturamento.operacoes', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->decimal('valor_utilizado', 15, 2);
            $table->decimal('valor_taxa_beneficiario', 15, 2)->default(0);
            $table->date('data_utilizacao');
            $table->boolean('faturado')->default(false);
            $table->uuid('beneficiario_uuid');
            $table->uuid('fatura_uuid')->nullable();
            $table->uuid('lancamento_uuid');
            $table->timestamps();

            $table->foreign('beneficiario_uuid')
                ->references('uuid')
                ->on('crm.pessoa')
                ->restrictOnDelete();

            $table->foreign('lancamento_uuid')
                ->references('uuid')
                ->on('faturamento.lancamento')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('faturamento.operacoes');
    }
};
