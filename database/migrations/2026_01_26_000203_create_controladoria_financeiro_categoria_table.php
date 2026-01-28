<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('controladoria.financeiro_categoria', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->text('descricao')->nullable();
            $table->integer('tipo')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('controladoria.financeiro_categoria');
    }
};
