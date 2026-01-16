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
        Schema::create('pessoa.pessoa', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            
            // Identificação
            $table->boolean('internacional')->default(false);
            $table->string('ruc', 30)->nullable()->unique();
            $table->string('cpf_cnpj', 20)->nullable()->unique();
            $table->enum('pf_pj', ['PF', 'PJ']);
            $table->string('nome', 200);
            
            // Tipos (flags)
            $table->boolean('cliente')->default(false);
            $table->boolean('fornecedor')->default(false);
            $table->boolean('frota')->default(false);
            $table->boolean('motorista')->default(false);
            $table->boolean('transportadora')->default(false);
            $table->boolean('posto')->default(false);
            $table->boolean('prospect')->default(false);
            $table->boolean('socio')->default(false);
            
            // Relacionamentos
            $table->foreignId('grupo_empresarial_id')->nullable()->constrained('pessoa.grupo_empresarial')->nullOnDelete();
            $table->foreignId('classificacao_id')->nullable()->constrained('pessoa.classificacao')->nullOnDelete();
            $table->foreignId('regiao_id')->nullable()->constrained('pessoa.regiao')->nullOnDelete();
            
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pessoa.pessoa');
    }
};
