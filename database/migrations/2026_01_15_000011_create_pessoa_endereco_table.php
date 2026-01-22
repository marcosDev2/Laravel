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
        Schema::create('pessoa.endereco', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('pessoa_id')->constrained('pessoa.pessoa')->cascadeOnDelete();
            $table->string('tipo', 50)->nullable(); // Comercial, Residencial, Entrega, Cobrança
            $table->string('cep', 10)->nullable();
            $table->foreignId('estado_id')->nullable()->constrained('public.estados')->nullOnDelete();
            $table->foreignId('cidade_id')->nullable()->constrained('public.cidades')->nullOnDelete();
            $table->string('logradouro', 200)->nullable();
            $table->string('numero', 20)->nullable();
            $table->string('complemento', 100)->nullable();
            $table->string('bairro', 100)->nullable();
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->boolean('principal')->default(false);
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['pessoa_id', 'tipo']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pessoa.endereco');
    }
};
