<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('faturamento.parametros_fatura', function (Blueprint $table) {
            $table->uuid('historico_uuid_lancamento')->nullable()->after('taxa');
            $table->uuid('categoria_financeira_uuid_lancamento')->nullable()->after('historico_uuid_lancamento');
            $table->uuid('centro_custo_uuid_lancamento')->nullable()->after('categoria_financeira_uuid_lancamento');
            $table->uuid('conta_fluxo_uuid_lancamento')->nullable()->after('centro_custo_uuid_lancamento');
            $table->uuid('historico_uuid_consumo')->nullable()->after('conta_fluxo_uuid_lancamento');
            $table->uuid('categoria_financeira_uuid_consumo')->nullable()->after('historico_uuid_consumo');
            $table->uuid('centro_custo_uuid_consumo')->nullable()->after('categoria_financeira_uuid_consumo');
            $table->uuid('conta_fluxo_uuid_consumo')->nullable()->after('centro_custo_uuid_consumo');

            $table->foreign('historico_uuid_lancamento')
                ->references('uuid')
                ->on('controladoria.historico')
                ->restrictOnDelete();
            $table->foreign('categoria_financeira_uuid_lancamento')
                ->references('uuid')
                ->on('controladoria.financeiro_categoria')
                ->restrictOnDelete();
            $table->foreign('centro_custo_uuid_lancamento')
                ->references('uuid')
                ->on('controladoria.centro_de_custo')
                ->restrictOnDelete();
            $table->foreign('conta_fluxo_uuid_lancamento')
                ->references('uuid')
                ->on('controladoria.plano_de_contas')
                ->restrictOnDelete();
            $table->foreign('historico_uuid_consumo')
                ->references('uuid')
                ->on('controladoria.historico')
                ->restrictOnDelete();
            $table->foreign('categoria_financeira_uuid_consumo')
                ->references('uuid')
                ->on('controladoria.financeiro_categoria')
                ->restrictOnDelete();
            $table->foreign('centro_custo_uuid_consumo')
                ->references('uuid')
                ->on('controladoria.centro_de_custo')
                ->restrictOnDelete();
            $table->foreign('conta_fluxo_uuid_consumo')
                ->references('uuid')
                ->on('controladoria.plano_de_contas')
                ->restrictOnDelete();
        });

        Schema::table('comercial.pipeline_produto_detalhe', function (Blueprint $table) {
            $table->uuid('historico_uuid_lancamento')->nullable()->after('taxa');
            $table->uuid('categoria_financeira_uuid_lancamento')->nullable()->after('historico_uuid_lancamento');
            $table->uuid('centro_custo_uuid_lancamento')->nullable()->after('categoria_financeira_uuid_lancamento');
            $table->uuid('conta_fluxo_uuid_lancamento')->nullable()->after('centro_custo_uuid_lancamento');
            $table->uuid('historico_uuid_consumo')->nullable()->after('conta_fluxo_uuid_lancamento');
            $table->uuid('categoria_financeira_uuid_consumo')->nullable()->after('historico_uuid_consumo');
            $table->uuid('centro_custo_uuid_consumo')->nullable()->after('categoria_financeira_uuid_consumo');
            $table->uuid('conta_fluxo_uuid_consumo')->nullable()->after('centro_custo_uuid_consumo');

            $table->foreign('historico_uuid_lancamento')
                ->references('uuid')
                ->on('controladoria.historico')
                ->restrictOnDelete();
            $table->foreign('categoria_financeira_uuid_lancamento')
                ->references('uuid')
                ->on('controladoria.financeiro_categoria')
                ->restrictOnDelete();
            $table->foreign('centro_custo_uuid_lancamento')
                ->references('uuid')
                ->on('controladoria.centro_de_custo')
                ->restrictOnDelete();
            $table->foreign('conta_fluxo_uuid_lancamento')
                ->references('uuid')
                ->on('controladoria.plano_de_contas')
                ->restrictOnDelete();
            $table->foreign('historico_uuid_consumo')
                ->references('uuid')
                ->on('controladoria.historico')
                ->restrictOnDelete();
            $table->foreign('categoria_financeira_uuid_consumo')
                ->references('uuid')
                ->on('controladoria.financeiro_categoria')
                ->restrictOnDelete();
            $table->foreign('centro_custo_uuid_consumo')
                ->references('uuid')
                ->on('controladoria.centro_de_custo')
                ->restrictOnDelete();
            $table->foreign('conta_fluxo_uuid_consumo')
                ->references('uuid')
                ->on('controladoria.plano_de_contas')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('comercial.pipeline_produto_detalhe', function (Blueprint $table) {
            $table->dropForeign(['historico_uuid_lancamento']);
            $table->dropForeign(['categoria_financeira_uuid_lancamento']);
            $table->dropForeign(['centro_custo_uuid_lancamento']);
            $table->dropForeign(['conta_fluxo_uuid_lancamento']);
            $table->dropForeign(['historico_uuid_consumo']);
            $table->dropForeign(['categoria_financeira_uuid_consumo']);
            $table->dropForeign(['centro_custo_uuid_consumo']);
            $table->dropForeign(['conta_fluxo_uuid_consumo']);

            $table->dropColumn([
                'historico_uuid_lancamento',
                'categoria_financeira_uuid_lancamento',
                'centro_custo_uuid_lancamento',
                'conta_fluxo_uuid_lancamento',
                'historico_uuid_consumo',
                'categoria_financeira_uuid_consumo',
                'centro_custo_uuid_consumo',
                'conta_fluxo_uuid_consumo',
            ]);
        });

        Schema::table('faturamento.parametros_fatura', function (Blueprint $table) {
            $table->dropForeign(['historico_uuid_lancamento']);
            $table->dropForeign(['categoria_financeira_uuid_lancamento']);
            $table->dropForeign(['centro_custo_uuid_lancamento']);
            $table->dropForeign(['conta_fluxo_uuid_lancamento']);
            $table->dropForeign(['historico_uuid_consumo']);
            $table->dropForeign(['categoria_financeira_uuid_consumo']);
            $table->dropForeign(['centro_custo_uuid_consumo']);
            $table->dropForeign(['conta_fluxo_uuid_consumo']);

            $table->dropColumn([
                'historico_uuid_lancamento',
                'categoria_financeira_uuid_lancamento',
                'centro_custo_uuid_lancamento',
                'conta_fluxo_uuid_lancamento',
                'historico_uuid_consumo',
                'categoria_financeira_uuid_consumo',
                'centro_custo_uuid_consumo',
                'conta_fluxo_uuid_consumo',
            ]);
        });
    }
};
