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
        Schema::create('pessoa.motorista', function (Blueprint $table) {
            $table->foreignId('pessoa_id')->primary()->constrained('pessoa.pessoa')->cascadeOnDelete();
            $table->uuid('uuid')->unique();
            $table->string('cnh', 20)->nullable();
            $table->date('cnh_validade')->nullable();
            $table->date('toxicologico_validade')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pessoa.motorista');
    }
};
