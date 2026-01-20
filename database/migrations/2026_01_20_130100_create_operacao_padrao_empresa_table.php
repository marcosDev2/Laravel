<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('controladoria.operacao_padrao_empresa', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->uuid('uuid')->default(DB::raw('gen_random_uuid()'))->unique();
            $table->unsignedBigInteger('operacao_padrao_id');
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('historico_id');
            $table->unsignedBigInteger('historico_conta_debito_id');
            $table->unsignedBigInteger('historico_conta_credito_id');
            $table->unsignedBigInteger('centro_de_custo_id')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('operacao_padrao_id')
                ->references('id')
                ->on('controladoria.operacao_padrao')
                ->cascadeOnDelete();

            $table->foreign('empresa_id')
                ->references('id')
                ->on('pessoa.empresa')
                ->cascadeOnDelete();

            $table->foreign('historico_id')
                ->references('id')
                ->on('controladoria.historico')
                ->cascadeOnDelete();

            $table->foreign('historico_conta_debito_id')
                ->references('id')
                ->on('controladoria.plano_de_contas')
                ->cascadeOnDelete();

            $table->foreign('historico_conta_credito_id')
                ->references('id')
                ->on('controladoria.plano_de_contas')
                ->cascadeOnDelete();

            $table->foreign('centro_de_custo_id')
                ->references('id')
                ->on('controladoria.centro_de_custo')
                ->nullOnDelete();

            $table->unique(['operacao_padrao_id', 'empresa_id'], 'operacao_padrao_empresa_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('controladoria.operacao_padrao_empresa');
    }
};
