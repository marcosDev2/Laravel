<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('controladoria.previsao_despesa', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('empresa_uuid');
            $table->uuid('pessoa_uuid');
            $table->uuid('historico_uuid');
            $table->uuid('categoria_financeira_uuid');
            $table->uuid('centro_custo_uuid');
            $table->uuid('conta_fluxo_uuid');
            $table->uuid('status_fatura_personalizado_uuid')->nullable();
            $table->string('documento')->nullable();
            $table->string('serie')->nullable();
            $table->text('observacao')->nullable();
            $table->date('data_inicial_vencimento');
            $table->integer('quantidade_meses');
            $table->decimal('valor_previsto', 15, 2);
            $table->char('status', 1)->default('A');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('empresa_uuid')
                ->references('uuid')
                ->on('crm.empresa')
                ->restrictOnDelete();
            $table->foreign('pessoa_uuid')
                ->references('uuid')
                ->on('crm.pessoa')
                ->restrictOnDelete();
            $table->foreign('historico_uuid')
                ->references('uuid')
                ->on('controladoria.historico')
                ->restrictOnDelete();
            $table->foreign('categoria_financeira_uuid')
                ->references('uuid')
                ->on('controladoria.financeiro_categoria')
                ->restrictOnDelete();
            $table->foreign('centro_custo_uuid')
                ->references('uuid')
                ->on('controladoria.centro_de_custo')
                ->restrictOnDelete();
            $table->foreign('conta_fluxo_uuid')
                ->references('uuid')
                ->on('controladoria.plano_de_contas')
                ->restrictOnDelete();
            $table->foreign('status_fatura_personalizado_uuid')
                ->references('uuid')
                ->on('controladoria.status_fatura_personalizado')
                ->nullOnDelete();

            $table->index('pessoa_uuid', 'previsao_despesa_pessoa_uuid_idx');
            $table->index('empresa_uuid', 'previsao_despesa_empresa_uuid_idx');
            $table->index('status', 'previsao_despesa_status_idx');
        });

        Schema::create('controladoria.previsao_despesa_competencia', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('previsao_despesa_uuid');
            $table->string('referencia', 7);
            $table->date('data_vencimento');
            $table->decimal('valor_previsto', 15, 2);
            $table->char('status', 1)->default('P');
            $table->timestamp('efetivada_em')->nullable();
            $table->date('data_emissao_efetivada')->nullable();
            $table->decimal('valor_efetivado', 15, 2)->nullable();
            $table->uuid('financeiro_fatura_uuid')->nullable();
            $table->timestamps();

            $table->foreign('previsao_despesa_uuid')
                ->references('uuid')
                ->on('controladoria.previsao_despesa')
                ->cascadeOnDelete();
            $table->foreign('financeiro_fatura_uuid')
                ->references('uuid')
                ->on('controladoria.financeiro_fatura')
                ->nullOnDelete();

            $table->unique(['previsao_despesa_uuid', 'referencia'], 'previsao_despesa_comp_ref_unique');
            $table->index('status', 'previsao_despesa_comp_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('controladoria.previsao_despesa_competencia');
        Schema::dropIfExists('controladoria.previsao_despesa');
    }
};
