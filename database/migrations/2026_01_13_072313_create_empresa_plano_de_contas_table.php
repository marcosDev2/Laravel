<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('controladoria.empresa_plano_de_contas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('empresa_id');
            $table->foreignId('plano_de_contas_id');

            $table->boolean('ativo')->default(true);

            $table->timestamps();

            // evita duplicar vínculo
            $table->unique(['empresa_id', 'plano_de_contas_id'], 'empresa_plano_unique');

            // FK manual (com schema)
            $table->foreign('empresa_id')
                ->references('id')
                ->on('pessoa.empresa')
                ->cascadeOnDelete();

            $table->foreign('plano_de_contas_id')
                ->references('id')
                ->on('controladoria.plano_de_contas')
                ->cascadeOnDelete();

            $table->softDeletes();

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('controladoria.empresa_plano_de_contas');
    }
};
