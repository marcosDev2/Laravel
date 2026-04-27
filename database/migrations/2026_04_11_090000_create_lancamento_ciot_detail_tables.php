<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lancamento.lancamento_detalhado_informacoes_saldo', function (Blueprint $table) {
            $table->uuid('lancamento_uuid')->primary();
            $table->boolean('recalcular_frete')->default(false);
            $table->boolean('aplicar_quebra')->default(false);
            $table->char('tipo_quebra', 1)->nullable();
            $table->decimal('valor_estadia', 15, 2)->default(0);
            $table->decimal('tolerancia', 10, 4)->default(0);
            $table->decimal('outros', 15, 2)->default(0);
            $table->decimal('valor_total_frete', 15, 2)->default(0);
            $table->decimal('peso_inicio', 15, 3)->nullable();
            $table->decimal('peso_final', 15, 3)->nullable();
            $table->decimal('valor_pedagio', 15, 2)->default(0);
            $table->decimal('valor_acrescimo', 15, 2)->default(0);
            $table->decimal('valor_adiantamentos', 15, 2)->default(0);
            $table->decimal('valor_total', 15, 2)->default(0);
            $table->decimal('valor_mercadoria', 15, 2)->default(0);
            $table->decimal('ppt_motorista', 15, 2)->default(0);
            $table->decimal('ppt_empresa', 15, 2)->nullable();
            $table->decimal('icms', 15, 2)->default(0);
            $table->decimal('gris', 15, 2)->default(0);
            $table->decimal('irrf', 15, 2)->default(0);
            $table->decimal('sest', 15, 2)->default(0);
            $table->decimal('inss', 15, 2)->default(0);
            $table->boolean('calculado_integracao')->default(false);
            $table->timestamps();

            $table->foreign('lancamento_uuid')
                ->references('uuid')
                ->on('lancamento.lancamento')
                ->cascadeOnDelete();
        });

        Schema::create('lancamento.lancamento_detalhado_rota', function (Blueprint $table) {
            $table->uuid('lancamento_uuid')->primary();
            $table->uuid('cidade_origem_uuid')->nullable();
            $table->uuid('cidade_destino_uuid')->nullable();
            $table->decimal('distancia_km', 10, 2)->nullable();
            $table->timestamps();

            $table->foreign('lancamento_uuid')
                ->references('uuid')
                ->on('lancamento.lancamento')
                ->cascadeOnDelete();

            $table->foreign('cidade_origem_uuid')
                ->references('uuid')
                ->on('public.cidades')
                ->nullOnDelete();

            $table->foreign('cidade_destino_uuid')
                ->references('uuid')
                ->on('public.cidades')
                ->nullOnDelete();
        });

        Schema::create('lancamento.lancamento_detalhado_consignatario_expedidor', function (Blueprint $table) {
            $table->uuid('lancamento_uuid')->primary();
            $table->string('cpf_cnpj', 20)->nullable();
            $table->string('nome', 255)->nullable();
            $table->timestamps();

            $table->foreign('lancamento_uuid')
                ->references('uuid')
                ->on('lancamento.lancamento')
                ->cascadeOnDelete();
        });

        Schema::create('lancamento.lancamento_detalhado_consignatario_recebedor', function (Blueprint $table) {
            $table->uuid('lancamento_uuid')->primary();
            $table->string('cpf_cnpj', 20)->nullable();
            $table->string('nome', 255)->nullable();
            $table->timestamps();

            $table->foreign('lancamento_uuid')
                ->references('uuid')
                ->on('lancamento.lancamento')
                ->cascadeOnDelete();
        });

        Schema::create('lancamento.lancamento_detalhado_produtos', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('lancamento_uuid');
            $table->string('ncm', 8);
            $table->timestamps();

            $table->foreign('lancamento_uuid')
                ->references('uuid')
                ->on('lancamento.lancamento')
                ->cascadeOnDelete();

            $table->unique(['lancamento_uuid', 'ncm'], 'lancamento_detalhado_produtos_unique');
        });

        Schema::create('lancamento.lancamento_detalhado_periodo_viagem', function (Blueprint $table) {
            $table->uuid('lancamento_uuid')->primary();
            $table->date('inicio')->nullable();
            $table->date('fim_previsto')->nullable();
            $table->date('fim_efetivo')->nullable();
            $table->timestamp('cancelamento')->nullable();
            $table->timestamps();

            $table->foreign('lancamento_uuid')
                ->references('uuid')
                ->on('lancamento.lancamento')
                ->cascadeOnDelete();
        });

        Schema::create('lancamento.lancamento_detalhado_remetente', function (Blueprint $table) {
            $table->uuid('lancamento_uuid')->primary();
            $table->string('cpf_cnpj', 20)->nullable();
            $table->string('nome', 255)->nullable();
            $table->timestamps();

            $table->foreign('lancamento_uuid')
                ->references('uuid')
                ->on('lancamento.lancamento')
                ->cascadeOnDelete();
        });

        Schema::create('lancamento.lancamento_detalhado_destinatario', function (Blueprint $table) {
            $table->uuid('lancamento_uuid')->primary();
            $table->string('cpf_cnpj', 20)->nullable();
            $table->string('nome', 255)->nullable();
            $table->timestamps();

            $table->foreign('lancamento_uuid')
                ->references('uuid')
                ->on('lancamento.lancamento')
                ->cascadeOnDelete();
        });

        Schema::create('lancamento.lancamento_detalhado_beneficiario', function (Blueprint $table) {
            $table->uuid('lancamento_uuid')->primary();
            $table->char('tipo_beneficiario', 1);
            $table->timestamps();

            $table->foreign('lancamento_uuid')
                ->references('uuid')
                ->on('lancamento.lancamento')
                ->cascadeOnDelete();
        });

        Schema::create('lancamento.veiculo', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->string('rntrc', 20);
            $table->string('placa', 10);
            $table->string('tipo', 20);
            $table->timestamps();

            $table->unique(['placa', 'rntrc', 'tipo'], 'lancamento_veiculo_unique');
        });

        Schema::create('lancamento.lancamento_detalhado_veiculo', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('lancamento_uuid');
            $table->uuid('veiculo_uuid');
            $table->string('veiculo_tipo', 20);
            $table->timestamps();

            $table->foreign('lancamento_uuid')
                ->references('uuid')
                ->on('lancamento.lancamento')
                ->cascadeOnDelete();

            $table->foreign('veiculo_uuid')
                ->references('uuid')
                ->on('lancamento.veiculo')
                ->restrictOnDelete();

            $table->unique(['lancamento_uuid', 'veiculo_tipo'], 'lancamento_detalhado_veiculo_unique');
        });

        Schema::create('lancamento.lancamento_detalhado_motorista', function (Blueprint $table) {
            $table->uuid('lancamento_uuid')->primary();
            $table->uuid('motorista_pessoa_uuid')->nullable();
            $table->string('cpf', 14)->nullable();
            $table->string('nome', 255)->nullable();
            $table->string('celular', 20)->nullable();
            $table->timestamps();

            $table->foreign('lancamento_uuid')
                ->references('uuid')
                ->on('lancamento.lancamento')
                ->cascadeOnDelete();

            $table->foreign('motorista_pessoa_uuid')
                ->references('uuid')
                ->on('crm.pessoa')
                ->nullOnDelete();
        });

        Schema::create('lancamento.lancamento_detalhado_proprietario', function (Blueprint $table) {
            $table->uuid('lancamento_uuid')->primary();
            $table->uuid('proprietario_pessoa_uuid')->nullable();
            $table->string('cpf_cnpj', 20)->nullable();
            $table->string('nome', 255)->nullable();
            $table->timestamps();

            $table->foreign('lancamento_uuid')
                ->references('uuid')
                ->on('lancamento.lancamento')
                ->cascadeOnDelete();

            $table->foreign('proprietario_pessoa_uuid')
                ->references('uuid')
                ->on('crm.pessoa')
                ->nullOnDelete();
        });

        Schema::create('lancamento.lancamento_detalhado_ciot', function (Blueprint $table) {
            $table->uuid('lancamento_uuid')->primary();
            $table->uuid('integracao_acesso_uuid')->nullable();
            $table->uuid('contratante_transportadora_uuid')->nullable();
            $table->string('contratante_rntrc', 20)->nullable();
            $table->string('numero', 60)->nullable();
            $table->string('inteiro_base', 60)->nullable();
            $table->string('tipo_operacao', 40)->nullable();
            $table->jsonb('payload_entrada_json')->nullable();
            $table->jsonb('payload_resposta_json')->nullable();
            $table->timestamps();

            $table->foreign('lancamento_uuid')
                ->references('uuid')
                ->on('lancamento.lancamento')
                ->cascadeOnDelete();
        });

        Schema::create('lancamento.lancamento_detalhado_referencia_documental', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('lancamento_uuid');
            $table->string('tipo_referencia', 20);
            $table->string('tipo', 20)->nullable();
            $table->string('numero', 40);
            $table->string('serie', 10)->nullable();
            $table->timestamps();

            $table->foreign('lancamento_uuid')
                ->references('uuid')
                ->on('lancamento.lancamento')
                ->cascadeOnDelete();

            $table->unique(['lancamento_uuid', 'tipo_referencia'], 'lancamento_ref_documental_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lancamento.lancamento_detalhado_referencia_documental');
        Schema::dropIfExists('lancamento.lancamento_detalhado_ciot');
        Schema::dropIfExists('lancamento.lancamento_detalhado_proprietario');
        Schema::dropIfExists('lancamento.lancamento_detalhado_motorista');
        Schema::dropIfExists('lancamento.lancamento_detalhado_veiculo');
        Schema::dropIfExists('lancamento.veiculo');
        Schema::dropIfExists('lancamento.lancamento_detalhado_beneficiario');
        Schema::dropIfExists('lancamento.lancamento_detalhado_destinatario');
        Schema::dropIfExists('lancamento.lancamento_detalhado_remetente');
        Schema::dropIfExists('lancamento.lancamento_detalhado_periodo_viagem');
        Schema::dropIfExists('lancamento.lancamento_detalhado_produtos');
        Schema::dropIfExists('lancamento.lancamento_detalhado_consignatario_recebedor');
        Schema::dropIfExists('lancamento.lancamento_detalhado_consignatario_expedidor');
        Schema::dropIfExists('lancamento.lancamento_detalhado_rota');
        Schema::dropIfExists('lancamento.lancamento_detalhado_informacoes_saldo');
    }
};
