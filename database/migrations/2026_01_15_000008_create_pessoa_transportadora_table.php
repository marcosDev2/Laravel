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
        Schema::create('pessoa.pessoa_transportadora', function (Blueprint $table) {
            $table->foreignId('pessoa_id')->primary()->constrained('pessoa.pessoa')->cascadeOnDelete();
            $table->foreignId('tms_id')->nullable()->constrained('pessoa.tms')->nullOnDelete();
            $table->string('rntrc', 20)->nullable();
            $table->boolean('separar_fatura')->default(false);
            $table->boolean('enviar_protocolo')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pessoa.pessoa_transportadora');
    }
};
