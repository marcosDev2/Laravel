<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('faturamento.parametro_app_consumo_default', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->string('tipo_parceiro', 20);
            $table->uuid('produto_servicos_uuid');
            $table->decimal('taxa', 5, 2);
            $table->unsignedInteger('max_consumos_total')->nullable();
            $table->unsignedInteger('max_consumos_dia')->nullable();
            $table->string('tipo_pagamento_default', 30)->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();

            $table->foreign('produto_servicos_uuid', 'fat_param_app_consumo_default_produto_fk')
                ->references('uuid')
                ->on('comercial.produto_servicos')
                ->restrictOnDelete();
            $table->index(['tipo_parceiro', 'produto_servicos_uuid', 'ativo'], 'fat_param_app_consumo_default_lookup_idx');
        });

        Schema::create('faturamento.parametro_app_consumo_pessoa', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('pessoa_uuid');
            $table->string('tipo_parceiro', 20);
            $table->uuid('produto_servicos_uuid');
            $table->decimal('taxa', 5, 2);
            $table->unsignedInteger('max_consumos_total')->nullable();
            $table->unsignedInteger('max_consumos_dia')->nullable();
            $table->string('tipo_pagamento_default', 30)->nullable();
            $table->string('origem', 20)->default('default');
            $table->uuid('parametro_app_consumo_default_uuid')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();

            $table->foreign('pessoa_uuid', 'fat_param_app_consumo_pessoa_pessoa_fk')
                ->references('uuid')
                ->on('crm.pessoa')
                ->restrictOnDelete();
            $table->foreign('produto_servicos_uuid', 'fat_param_app_consumo_pessoa_produto_fk')
                ->references('uuid')
                ->on('comercial.produto_servicos')
                ->restrictOnDelete();
            $table->foreign('parametro_app_consumo_default_uuid', 'fat_param_app_consumo_pessoa_default_fk')
                ->references('uuid')
                ->on('faturamento.parametro_app_consumo_default')
                ->nullOnDelete();
            $table->index(['pessoa_uuid', 'produto_servicos_uuid', 'ativo'], 'fat_param_app_consumo_pessoa_lookup_idx');
        });

        Schema::table('lancamento.operacoes', function (Blueprint $table) {
            $table->decimal('taxa_percentual_snapshot', 5, 2)->nullable()->after('valor_taxa_beneficiario');
            $table->uuid('parametro_app_consumo_pessoa_uuid')->nullable()->after('taxa_percentual_snapshot');

            $table->foreign('parametro_app_consumo_pessoa_uuid', 'lanc_operacoes_param_app_consumo_pessoa_fk')
                ->references('uuid')
                ->on('faturamento.parametro_app_consumo_pessoa')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('lancamento.operacoes', function (Blueprint $table) {
            $table->dropForeign('lanc_operacoes_param_app_consumo_pessoa_fk');
            $table->dropColumn(['taxa_percentual_snapshot', 'parametro_app_consumo_pessoa_uuid']);
        });

        Schema::dropIfExists('faturamento.parametro_app_consumo_pessoa');
        Schema::dropIfExists('faturamento.parametro_app_consumo_default');
    }
};
