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
        Schema::create('pessoa.socio', function (Blueprint $table) {
            $table->foreignId('pessoa_id')->primary()->constrained('pessoa.pessoa')->cascadeOnDelete();
            $table->uuid('uuid')->unique();
            $table->foreignId('pessoa_juridica_id')->constrained('pessoa.pessoa')->cascadeOnDelete();
            $table->foreignId('qualificacao_socio_id')->nullable()->constrained('pessoa.qualificacao_socio')->nullOnDelete();
            $table->decimal('cota', 10, 4)->nullable();
            $table->string('qsa', 100)->nullable();
            $table->timestamps();
            
            $table->unique(['pessoa_id', 'pessoa_juridica_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pessoa.socio');
    }
};
