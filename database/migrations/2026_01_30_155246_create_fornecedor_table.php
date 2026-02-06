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
        Schema::create('crm.fornecedor', function (Blueprint $table) {
            $table->id();
            $table->uuid('pessoa_uuid')->index();
            $table->uuid('financeiro_categoria_uuid')->nullable();
            $table->foreign('financeiro_categoria_uuid')->references('uuid')->on('controladoria.financeiro_categoria')->onDelete('set null');
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('crm.fornecedor');
    }
};
