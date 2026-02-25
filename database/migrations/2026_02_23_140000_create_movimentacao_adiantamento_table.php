<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('controladoria.movimentacao_adiantamento', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('financeiro_fatura_uuid');
            $table->uuid('financeiro_fatura_baixa_uuid');
            $table->decimal('valor', 15, 2);
            $table->text('descricao')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->foreign('financeiro_fatura_uuid')
                ->references('uuid')
                ->on('controladoria.financeiro_fatura')
                ->cascadeOnDelete();

            $table->foreign('financeiro_fatura_baixa_uuid')
                ->references('uuid')
                ->on('controladoria.financeiro_fatura')
                ->cascadeOnDelete();

            $table->index('financeiro_fatura_uuid', 'mov_adiantamento_fatura_uuid_idx');
            $table->index('financeiro_fatura_baixa_uuid', 'mov_adiantamento_baixa_uuid_idx');
        });
    }

    public function down(): void
    {
        Schema::table('controladoria.movimentacao_adiantamento', function (Blueprint $table) {
            $table->dropIndex('mov_adiantamento_fatura_uuid_idx');
            $table->dropIndex('mov_adiantamento_baixa_uuid_idx');
            $table->dropForeign(['financeiro_fatura_uuid']);
            $table->dropForeign(['financeiro_fatura_baixa_uuid']);
        });

        Schema::dropIfExists('controladoria.movimentacao_adiantamento');
    }
};
