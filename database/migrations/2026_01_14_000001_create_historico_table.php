<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('controladoria.historico', function (Blueprint $table) {
            $table->id();
            // $table->unsignedBigInteger('empresa_id')->nullable();
            $table->integer('tipo')->default(0);
            $table->text('descricao')->nullable();
            $table->unsignedBigInteger('conta_debito_id')->nullable();
            $table->unsignedBigInteger('conta_credito_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->boolean('ativo')->default(true);
            $table->softDeletes();
            $table->timestamps();

            // FK constraints may be added if desired
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('controladoria.historico');
    }
};
