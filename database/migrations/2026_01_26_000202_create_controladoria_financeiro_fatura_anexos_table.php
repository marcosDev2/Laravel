<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('controladoria.financeiro_fatura_anexos', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('fatura_id');
            $table->date('data_anexo')->nullable();
            $table->text('usuario_anexo')->nullable();
            $table->string('anexo')->nullable();
            $table->timestamps();

            $table->foreign('fatura_id')
                ->references('id')
                ->on('controladoria.financeiro_fatura')
                ->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('controladoria.financeiro_fatura_anexos');
    }
};
