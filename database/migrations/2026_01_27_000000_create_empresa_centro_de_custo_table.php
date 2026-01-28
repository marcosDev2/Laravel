<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('controladoria.empresa_centro_de_custo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('pessoa.empresa');
            $table->foreignId('centro_de_custo_id')->constrained('controladoria.centro_de_custo');
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('controladoria.empresa_centro_de_custo');
    }
};
