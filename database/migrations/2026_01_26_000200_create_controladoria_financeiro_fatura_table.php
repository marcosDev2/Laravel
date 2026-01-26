<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('controladoria.financeiro_fatura', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('uuid')->nullable();
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('pessoa_id');
            $table->unsignedBigInteger('historico_id');
            $table->unsignedBigInteger('categoria_financeira_id');
            $table->unsignedBigInteger('centro_custo_id');
            $table->unsignedBigInteger('conta_fluxo_id');
            $table->integer('tipo')->nullable();
            $table->string('documento')->nullable();
            $table->string('serie')->nullable();
            $table->string('emissao')->nullable();
            $table->string('lancamento')->nullable();
            $table->date('vencimento')->nullable();
            $table->integer('numero_parcela')->nullable();
            $table->integer('total_parcelas')->nullable();
            $table->decimal('valor', 10, 2)->nullable();
            $table->text('observacao')->nullable();
            $table->char('status', 1)->nullable();
            $table->timestamps();

            $table->foreign('empresa_id')
                ->references('id')
                ->on('pessoa.empresa')
                ->onDelete('restrict');

            $table->foreign('pessoa_id')
                ->references('id')
                ->on('pessoa.pessoa')
                ->onDelete('restrict');

            $table->foreign('historico_id')
                ->references('id')
                ->on('controladoria.historico')
                ->onDelete('restrict');

            $table->foreign('centro_custo_id')
                ->references('id')
                ->on('controladoria.centro_de_custo')
                ->onDelete('restrict');

            $table->foreign('conta_fluxo_id')
                ->references('id')
                ->on('controladoria.plano_de_contas')
                ->onDelete('restrict');
        });
    }

    public function down()
    {
        Schema::dropIfExists('controladoria.financeiro_fatura');
    }
};
