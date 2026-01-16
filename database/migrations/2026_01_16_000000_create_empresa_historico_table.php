<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('controladoria.empresa_historico', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('historico_id');
            $table->boolean('ativo')->default(true);
            $table->timestamps();

            $table->unique(['empresa_id', 'historico_id'], 'empresa_historico_emp_hist_unique');
            $table->index('empresa_id');
            $table->index('historico_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('controladoria.empresa_historico');
    }
};
