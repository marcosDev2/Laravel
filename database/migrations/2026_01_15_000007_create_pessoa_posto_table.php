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
        Schema::create('pessoa.pessoa_posto', function (Blueprint $table) {
            $table->foreignId('pessoa_id')->primary()->constrained('pessoa.pessoa')->cascadeOnDelete();
            $table->foreignId('rede_id')->nullable()->constrained('pessoa.rede')->nullOnDelete();
            $table->foreignId('bandeira_id')->nullable()->constrained('pessoa.bandeira')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pessoa.pessoa_posto');
    }
};
