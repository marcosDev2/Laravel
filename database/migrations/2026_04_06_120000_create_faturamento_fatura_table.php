<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faturamento.fatura', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('pessoa_uuid');
            $table->uuid('produto_servicos_uuid');
            $table->uuid('parametro_fatura_uuid');
            $table->uuid('plano_pagamento_uuid');
            $table->uuid('tipo_faturamento_uuid');
            $table->date('data');
            $table->string('regra_origem', 20);
            $table->string('tipo', 20);
            $table->string('status', 20);
            $table->date('periodo_inicio');
            $table->date('periodo_fim');
            $table->date('data_vencimento')->nullable();
            $table->decimal('taxa_snapshot', 15, 2);
            $table->decimal('valor_bruto', 15, 2)->default(0);
            $table->decimal('valor_taxa', 15, 2)->default(0);
            $table->decimal('valor_final', 15, 2)->default(0);
            $table->decimal('envio_valor', 15, 2)->default(0);
            $table->boolean('financeiro_integrado')->default(false);
            $table->uuid('financeiro_fatura_uuid')->nullable();
            $table->timestamps();

            $table->foreign('pessoa_uuid')
                ->references('uuid')
                ->on('crm.pessoa')
                ->restrictOnDelete();

            $table->foreign('produto_servicos_uuid')
                ->references('uuid')
                ->on('comercial.produto_servicos')
                ->restrictOnDelete();

            $table->foreign('parametro_fatura_uuid')
                ->references('uuid')
                ->on('faturamento.parametros_fatura')
                ->restrictOnDelete();

            $table->foreign('plano_pagamento_uuid')
                ->references('uuid')
                ->on('comercial.plano_pagamento')
                ->restrictOnDelete();

            $table->foreign('tipo_faturamento_uuid')
                ->references('uuid')
                ->on('comercial.tipo_faturamento')
                ->restrictOnDelete();

            $table->foreign('financeiro_fatura_uuid')
                ->references('uuid')
                ->on('controladoria.financeiro_fatura')
                ->nullOnDelete();

            $table->index(['pessoa_uuid', 'status'], 'fat_fatura_pessoa_status_idx');
            $table->index('parametro_fatura_uuid', 'fat_fatura_parametro_idx');
            $table->index(['tipo', 'data'], 'fat_fatura_tipo_data_idx');
            $table->index(['regra_origem', 'periodo_inicio', 'periodo_fim'], 'fat_fatura_regra_periodo_idx');
            $table->index('financeiro_integrado', 'fat_fatura_financeiro_integrado_idx');
        });

        DB::statement(<<<'SQL'
            ALTER TABLE faturamento.fatura
            ADD CONSTRAINT faturamento_fatura_regra_origem_check
            CHECK (regra_origem IN ('EMISSAO', 'CONSUMO'))
        SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE faturamento.fatura
            ADD CONSTRAINT faturamento_fatura_tipo_check
            CHECK (tipo IN ('LANCAMENTO', 'CONSUMO'))
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('faturamento.fatura');
    }
};
