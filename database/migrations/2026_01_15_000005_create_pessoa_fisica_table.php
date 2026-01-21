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
        Schema::create('pessoa.fisica', function (Blueprint $table) {
            $table->foreignId('pessoa_id')->primary()->constrained('pessoa.pessoa')->cascadeOnDelete();
            $table->uuid('uuid')->unique();
            $table->string('rg', 20)->nullable()->unique();
            $table->string('orgao_emissor', 20)->nullable();
            $table->date('data_emissao')->nullable();
            $table->date('data_nascimento')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pessoa.fisica');
    }
};
