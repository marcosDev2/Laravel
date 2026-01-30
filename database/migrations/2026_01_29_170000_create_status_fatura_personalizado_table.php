<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('controladoria.status_fatura_personalizado', function (Blueprint $table) {
            $table->uuid('uuid')->primary();
            $table->string('descricao');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('controladoria.status_fatura_personalizado');
    }
};
