<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('faturamento.conferencia_anotacoes');
        Schema::dropIfExists('faturamento.lancamento_anexos');
        Schema::dropIfExists('faturamento.operacoes');
        Schema::dropIfExists('faturamento.lancamento_item');
        Schema::dropIfExists('faturamento.lancamento');

        Schema::create('faturamento.lancamento', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->string('numero_doc', 120);
            $table->uuid('produto_uuid');
            $table->timestamps();

            $table->index('numero_doc', 'faturamento_lancamento_numero_doc_idx');
        });

        Schema::create('faturamento.lancamento_item', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->decimal('valor', 15, 2);
            $table->date('data');
            $table->char('lancamento_beneficiario_status', 1);
            $table->char('lancamento_status', 1);
            $table->decimal('saldo_residual', 15, 2)->default(0);
            $table->boolean('conferido')->default(false);
            $table->decimal('valor_taxa_posto_transp', 15, 2)->default(0);
            $table->decimal('valor_taxa_transportadora', 15, 2)->default(0);
            $table->string('cnpj_cpf_beneficiario', 20);
            $table->string('token', 255);
            $table->uuid('motivo_reprovacao_uuid')->nullable();
            $table->uuid('tipo_documento_uuid');
            $table->uuid('complemento_uuid')->nullable();
            $table->uuid('empresa_uuid');
            $table->uuid('transportadora_uuid')->nullable();
            $table->boolean('faturado_transportadora')->default(false);
            $table->uuid('fatura_transportadora_uuid')->nullable();
            $table->uuid('lancamento_uuid');
            $table->timestamps();

            $table->foreign('motivo_reprovacao_uuid')
                ->references('uuid')
                ->on('faturamento.motivo_reprovacao')
                ->nullOnDelete();

            $table->foreign('tipo_documento_uuid')
                ->references('uuid')
                ->on('faturamento.tipo_documento')
                ->restrictOnDelete();

            $table->foreign('empresa_uuid')
                ->references('uuid')
                ->on('crm.empresa')
                ->restrictOnDelete();

            $table->foreign('transportadora_uuid')
                ->references('pessoa_uuid')
                ->on('crm.transportadora')
                ->nullOnDelete();

            $table->foreign('lancamento_uuid')
                ->references('uuid')
                ->on('faturamento.lancamento')
                ->cascadeOnDelete();
        });

        Schema::create('faturamento.operacoes', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->decimal('valor_utilizado', 15, 2);
            $table->decimal('valor_taxa_beneficiario', 15, 2)->default(0);
            $table->date('data_utilizacao');
            $table->boolean('faturado')->default(false);
            $table->uuid('beneficiario_uuid');
            $table->uuid('fatura_uuid')->nullable();
            $table->uuid('lancamento_item_uuid');
            $table->timestamps();

            $table->foreign('beneficiario_uuid')
                ->references('uuid')
                ->on('crm.pessoa')
                ->restrictOnDelete();

            $table->foreign('lancamento_item_uuid')
                ->references('uuid')
                ->on('faturamento.lancamento_item')
                ->cascadeOnDelete();
        });

        Schema::create('faturamento.lancamento_anexos', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->string('parcelamento_serial', 120);
            $table->date('data_anexo')->nullable();
            $table->text('usuario_anexo')->nullable();
            $table->string('anexo')->nullable();
            $table->timestamps();

            $table->index('parcelamento_serial', 'faturamento_lancamento_anexos_parcelamento_idx');
        });

        Schema::create('faturamento.conferencia_anotacoes', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('lancamento_item_uuid');
            $table->timestamp('data')->nullable();
            $table->text('usuario_anotacao')->nullable();
            $table->text('anotacao')->nullable();
            $table->timestamps();

            $table->foreign('lancamento_item_uuid')
                ->references('uuid')
                ->on('faturamento.lancamento_item')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faturamento.conferencia_anotacoes');
        Schema::dropIfExists('faturamento.lancamento_anexos');
        Schema::dropIfExists('faturamento.operacoes');
        Schema::dropIfExists('faturamento.lancamento_item');
        Schema::dropIfExists('faturamento.lancamento');

        Schema::create('faturamento.lancamento', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->decimal('valor', 15, 2);
            $table->date('data');
            $table->char('lancamento_beneficiario_status', 1);
            $table->char('lancamento_status', 1);
            $table->decimal('saldo_residual', 15, 2)->default(0);
            $table->boolean('conferido')->default(false);
            $table->decimal('valor_taxa_posto_transp', 15, 2)->default(0);
            $table->decimal('valor_taxa_transportadora', 15, 2)->default(0);
            $table->string('cnpj_cpf_beneficiario', 20);
            $table->string('token', 255);
            $table->uuid('motivo_reprovacao_uuid')->nullable();
            $table->uuid('tipo_documento_uuid');
            $table->uuid('complemento_uuid')->nullable();
            $table->uuid('empresa_uuid');
            $table->uuid('transportadora_uuid')->nullable();
            $table->boolean('faturado_transportadora')->default(false);
            $table->uuid('fatura_transportadora_uuid')->nullable();
            $table->timestamps();

            $table->foreign('motivo_reprovacao_uuid')
                ->references('uuid')
                ->on('faturamento.motivo_reprovacao')
                ->nullOnDelete();

            $table->foreign('tipo_documento_uuid')
                ->references('uuid')
                ->on('faturamento.tipo_documento')
                ->restrictOnDelete();

            $table->foreign('empresa_uuid')
                ->references('uuid')
                ->on('crm.empresa')
                ->restrictOnDelete();

            $table->foreign('transportadora_uuid')
                ->references('pessoa_uuid')
                ->on('crm.transportadora')
                ->nullOnDelete();
        });

        Schema::create('faturamento.lancamento_item', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->string('numero_doc', 120);
            $table->uuid('produto_uuid');
            $table->uuid('lancamento_uuid');
            $table->timestamps();

            $table->foreign('lancamento_uuid')
                ->references('uuid')
                ->on('faturamento.lancamento')
                ->cascadeOnDelete();
        });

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
};
