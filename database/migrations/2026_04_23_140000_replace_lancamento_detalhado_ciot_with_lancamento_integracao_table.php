<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lancamento.lancamento_integracao', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('lancamento_uuid');
            $table->uuid('integracao_acesso_uuid')->nullable();
            $table->uuid('contratante_transportadora_uuid')->nullable();
            $table->string('contratante_rntrc', 20)->nullable();
            $table->string('numero_integracao', 60)->nullable();
            $table->string('numero_base_integracao', 60)->nullable();
            $table->string('protocolo_integracao', 60)->nullable();
            $table->string('tipo_operacao_integracao', 40)->nullable();
            $table->jsonb('payload_entrada_json')->nullable();
            $table->jsonb('payload_resposta_json')->nullable();
            $table->timestamps();

            $table->foreign('lancamento_uuid')
                ->references('uuid')
                ->on('lancamento.lancamento')
                ->cascadeOnDelete();

            $table->foreign('integracao_acesso_uuid')
                ->references('uuid')
                ->on('lancamento.integracao_acesso')
                ->nullOnDelete();

            $table->foreign('contratante_transportadora_uuid')
                ->references('pessoa_uuid')
                ->on('crm.transportadora')
                ->nullOnDelete();

            $table->unique(['lancamento_uuid'], 'lancamento_integracao_lancamento_uuid_unique');
        });

        Schema::dropIfExists('lancamento.lancamento_detalhado_ciot');
    }

    public function down(): void
    {
        Schema::create('lancamento.lancamento_detalhado_ciot', function (Blueprint $table) {
            $table->uuid('lancamento_uuid')->primary();
            $table->uuid('integracao_acesso_uuid')->nullable();
            $table->uuid('contratante_transportadora_uuid')->nullable();
            $table->string('contratante_rntrc', 20)->nullable();
            $table->string('numero', 60)->nullable();
            $table->string('inteiro_base', 60)->nullable();
            $table->string('protocolo_antt', 60)->nullable();
            $table->string('tipo_operacao', 40)->nullable();
            $table->jsonb('payload_entrada_json')->nullable();
            $table->jsonb('payload_resposta_json')->nullable();
            $table->timestamps();

            $table->foreign('lancamento_uuid')
                ->references('uuid')
                ->on('lancamento.lancamento')
                ->cascadeOnDelete();

            $table->foreign('integracao_acesso_uuid')
                ->references('uuid')
                ->on('lancamento.integracao_acesso')
                ->nullOnDelete();

            $table->foreign('contratante_transportadora_uuid')
                ->references('pessoa_uuid')
                ->on('crm.transportadora')
                ->nullOnDelete();
        });

        Schema::dropIfExists('lancamento.lancamento_integracao');
    }
};
