<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Tabela de vínculo entre pessoa sócia e pessoa jurídica
     * Uma PJ pode ter vários sócios
     * Um sócio pode estar vinculado a várias PJs
     */
    public function up(): void
    {
        Schema::create('pessoa.socio_vinculo', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('pessoa_juridica_id')->constrained('pessoa.pessoa')->cascadeOnDelete();
            $table->foreignId('pessoa_socio_id')->constrained('pessoa.pessoa')->cascadeOnDelete();
            $table->foreignId('qualificacao_socio_id')->nullable()->constrained('pessoa.qualificacao_socio')->nullOnDelete();
            $table->decimal('cota', 10, 4)->nullable();
            $table->timestamps();
            
            // Um sócio só pode estar vinculado uma vez à mesma PJ
            $table->unique(['pessoa_juridica_id', 'pessoa_socio_id']);
            $table->index('pessoa_socio_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pessoa.socio_vinculo');
    }
};
