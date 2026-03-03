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
                ->references('uuid')
                ->on('crm.empresa')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('faturamento.lancamento');
    }
};
