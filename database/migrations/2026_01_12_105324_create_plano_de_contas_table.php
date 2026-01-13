<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('controladoria.plano_de_contas', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();

            $table->integer('natureza_da_conta');
            $table->string('indice', 20);
            $table->text('descricao');
            $table->boolean('conta_sintetica')->default(false);
            $table->boolean('conta_fluxo')->default(false);
            $table->boolean('conta_bancaria')->default(false);
            
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('controladoria.plano_de_contas');
    }
};
