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
        // Adiciona a foreign key para pessoa.pessoa
        Schema::table('pessoa.empresa', function (Blueprint $table) {
            $table->foreign('pessoa_id')->references('id')->on('pessoa.pessoa')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pessoa.empresa', function (Blueprint $table) {
            $table->dropForeign(['pessoa_id']);
        });
    }
};
