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
        Schema::create('crm.pessoa', function (Blueprint $table) {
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
            
            // Relacionamentos (via UUID)
            $table->uuid('grupo_empresarial_uuid')->nullable()->index();
            $table->uuid('classificacao_uuid')->nullable()->index();
            $table->uuid('regiao_uuid')->nullable()->index();
            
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
        Schema::dropIfExists('crm.pessoa');
    }
};
