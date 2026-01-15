<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Create table under controladoria schema to match project convention
        Schema::create('controladoria.centro_de_custo', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('uuid', 70)->unique();
            $table->string('empresa_id', 70)->nullable();
            $table->text('descricao')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('controladoria.centro_de_custo');
    }
};
