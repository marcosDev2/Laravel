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
        Schema::create('pessoa.pessoa_dado_bancario', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('pessoa_id')->constrained('pessoa.pessoa')->cascadeOnDelete();
            $table->foreignId('banco_id')->constrained('pessoa.banco')->cascadeOnDelete();
            $table->string('agencia', 20);
            $table->string('conta', 30);
            $table->string('tipo_conta', 30); // Corrente, Poupança
            $table->boolean('principal')->default(false);
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->softDeletes();
            
            $table->index('pessoa_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pessoa.pessoa_dado_bancario');
    }
};
