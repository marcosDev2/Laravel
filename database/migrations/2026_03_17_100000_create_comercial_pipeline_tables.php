<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comercial.pipeline', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('canal_origem_uuid');
            $table->uuid('pessoa_uuid');
            $table->uuid('consultor_venda_uuid');
            $table->unsignedSmallInteger('funil')->default(1);
            $table->string('nome_contato', 255);
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('canal_origem_uuid')
                ->references('uuid')
                ->on('comercial.canal_origem')
                ->restrictOnDelete();

            $table->foreign('pessoa_uuid')
                ->references('uuid')
                ->on('crm.pessoa')
                ->restrictOnDelete();

            $table->foreign('consultor_venda_uuid')
                ->references('uuid')
                ->on('comercial.consultor_venda')
                ->restrictOnDelete();

            $table->index('funil', 'comercial_pipeline_funil_idx');
            $table->index('pessoa_uuid', 'comercial_pipeline_pessoa_uuid_idx');
            $table->index('consultor_venda_uuid', 'comercial_pipeline_consultor_uuid_idx');
            $table->index('canal_origem_uuid', 'comercial_pipeline_canal_uuid_idx');
        });

        Schema::create('comercial.pipeline_produto', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('pipeline_uuid');
            $table->uuid('produto_servicos_uuid');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('pipeline_uuid')
                ->references('uuid')
                ->on('comercial.pipeline')
                ->restrictOnDelete();

            $table->foreign('produto_servicos_uuid')
                ->references('uuid')
                ->on('comercial.produto_servicos')
                ->restrictOnDelete();

            $table->index('pipeline_uuid', 'comercial_pipeline_produto_pipeline_uuid_idx');
            $table->index('produto_servicos_uuid', 'comercial_pipeline_produto_produto_uuid_idx');
        });

        Schema::create('comercial.pipeline_produto_detalhe', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('pipeline_produto_uuid');
            $table->uuid('plano_pagamento_uuid');
            $table->uuid('tipo_faturamento_uuid');
            $table->decimal('taxa', 5, 2);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('pipeline_produto_uuid')
                ->references('uuid')
                ->on('comercial.pipeline_produto')
                ->restrictOnDelete();

            $table->foreign('plano_pagamento_uuid')
                ->references('uuid')
                ->on('comercial.plano_pagamento')
                ->restrictOnDelete();

            $table->foreign('tipo_faturamento_uuid')
                ->references('uuid')
                ->on('comercial.tipo_faturamento')
                ->restrictOnDelete();
        });

        Schema::create('comercial.transacoes_funil', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('pipeline_uuid');
            $table->unsignedSmallInteger('funil');
            $table->timestamp('data')->useCurrent();

            $table->foreign('pipeline_uuid')
                ->references('uuid')
                ->on('comercial.pipeline')
                ->restrictOnDelete();

            $table->index('pipeline_uuid', 'comercial_transacoes_funil_pipeline_uuid_idx');
            $table->index('funil', 'comercial_transacoes_funil_funil_idx');
        });

        Schema::create('comercial.pipeline_log', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('pipeline_uuid');
            $table->uuid('usuario_uuid')->nullable();
            $table->string('acao', 20);
            $table->string('entidade', 80);
            $table->uuid('entidade_uuid')->nullable();
            $table->jsonb('antes')->nullable();
            $table->jsonb('depois')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('pipeline_uuid')
                ->references('uuid')
                ->on('comercial.pipeline')
                ->restrictOnDelete();

            $table->foreign('usuario_uuid')
                ->references('uuid')
                ->on('auth.usuario')
                ->restrictOnDelete();

            $table->index('pipeline_uuid', 'comercial_pipeline_log_pipeline_uuid_idx');
            $table->index('usuario_uuid', 'comercial_pipeline_log_usuario_uuid_idx');
        });

        Schema::create('comercial.anotacoes', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('pipeline_uuid');
            $table->text('nota');
            $table->unsignedSmallInteger('funil');
            $table->uuid('usuario_uuid');
            $table->timestamps();

            $table->foreign('pipeline_uuid')
                ->references('uuid')
                ->on('comercial.pipeline')
                ->restrictOnDelete();

            $table->foreign('usuario_uuid')
                ->references('uuid')
                ->on('auth.usuario')
                ->restrictOnDelete();

            $table->index('pipeline_uuid', 'comercial_anotacoes_pipeline_uuid_idx');
            $table->index('usuario_uuid', 'comercial_anotacoes_usuario_uuid_idx');
        });

        Schema::create('comercial.anotacoes_anexo', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('anotacoes_uuid');
            $table->string('pasta', 500);
            $table->timestamps();

            $table->foreign('anotacoes_uuid')
                ->references('uuid')
                ->on('comercial.anotacoes')
                ->restrictOnDelete();

            $table->index('anotacoes_uuid', 'comercial_anotacoes_anexo_anotacao_uuid_idx');
        });

        Schema::create('comercial.analise_credito', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('pipeline_uuid')->unique('comercial_analise_credito_pipeline_uuid_unique');
            $table->text('analise_financeira')->nullable();
            $table->text('parecer_juridico')->nullable();
            $table->text('analise_risco')->nullable();
            $table->text('observacoes_finais')->nullable();
            $table->timestamps();

            $table->foreign('pipeline_uuid')
                ->references('uuid')
                ->on('comercial.pipeline')
                ->restrictOnDelete();
        });

        Schema::create('comercial.analise_credito_anexo', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('analise_credito_uuid');
            $table->string('pasta', 500);
            $table->timestamps();

            $table->foreign('analise_credito_uuid')
                ->references('uuid')
                ->on('comercial.analise_credito')
                ->restrictOnDelete();

            $table->index('analise_credito_uuid', 'comercial_analise_credito_anexo_credito_uuid_idx');
        });

        Schema::create('comercial.referencias_comerciais', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('analise_credito_uuid');
            $table->string('empresa', 255)->nullable();
            $table->string('nome', 255)->nullable();
            $table->string('telefone', 50)->nullable();
            $table->string('funcao', 255)->nullable();
            $table->timestamps();

            $table->foreign('analise_credito_uuid')
                ->references('uuid')
                ->on('comercial.analise_credito')
                ->restrictOnDelete();

            $table->index('analise_credito_uuid', 'comercial_referencias_comerciais_credito_uuid_idx');
        });

        Schema::create('comercial.parecer_alta_direcao', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('analise_credito_uuid')->unique('comercial_parecer_alta_direcao_credito_uuid_unique');
            $table->string('parecer', 20);
            $table->string('motivo_alterar', 30)->nullable();
            $table->text('observacoes')->nullable();
            $table->timestamps();

            $table->foreign('analise_credito_uuid')
                ->references('uuid')
                ->on('comercial.analise_credito')
                ->restrictOnDelete();
        });

        DB::statement(
            'CREATE UNIQUE INDEX comercial_pipeline_produto_unique_idx
             ON comercial.pipeline_produto (pipeline_uuid, produto_servicos_uuid)
             WHERE deleted_at IS NULL'
        );

        DB::statement(
            'CREATE UNIQUE INDEX comercial_pipeline_produto_detalhe_unique_idx
             ON comercial.pipeline_produto_detalhe (pipeline_produto_uuid)
             WHERE deleted_at IS NULL'
        );

        DB::statement(
            'ALTER TABLE comercial.pipeline
             ADD CONSTRAINT comercial_pipeline_funil_check
             CHECK (funil BETWEEN 1 AND 8)'
        );

        DB::statement(
            'ALTER TABLE comercial.pipeline_produto_detalhe
             ADD CONSTRAINT comercial_pipeline_produto_detalhe_taxa_check
             CHECK (taxa BETWEEN 0 AND 100)'
        );

        DB::statement(
            "ALTER TABLE comercial.parecer_alta_direcao
             ADD CONSTRAINT comercial_parecer_alta_direcao_parecer_check
             CHECK (parecer IN ('APROVADO', 'REPROVADO', 'ALTERAR'))"
        );

        DB::statement(
            "ALTER TABLE comercial.parecer_alta_direcao
             ADD CONSTRAINT comercial_parecer_alta_direcao_motivo_check
             CHECK (
                motivo_alterar IS NULL
                OR motivo_alterar IN ('ALTERACAO_PRODUTO', 'ALTERACAO_DOCUMENTACAO', 'ALTERACAO_ANALISE')
             )"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('comercial.parecer_alta_direcao');
        Schema::dropIfExists('comercial.referencias_comerciais');
        Schema::dropIfExists('comercial.analise_credito_anexo');
        Schema::dropIfExists('comercial.analise_credito');
        Schema::dropIfExists('comercial.anotacoes_anexo');
        Schema::dropIfExists('comercial.anotacoes');
        Schema::dropIfExists('comercial.pipeline_log');
        Schema::dropIfExists('comercial.transacoes_funil');
        Schema::dropIfExists('comercial.pipeline_produto_detalhe');
        Schema::dropIfExists('comercial.pipeline_produto');
        Schema::dropIfExists('comercial.pipeline');
    }
};
