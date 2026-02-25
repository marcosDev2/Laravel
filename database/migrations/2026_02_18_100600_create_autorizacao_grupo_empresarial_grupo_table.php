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
        if (Schema::hasTable('autorizacao.grupo_empresarial_grupo')) {
            return;
        }

        Schema::create('autorizacao.grupo_empresarial_grupo', function (Blueprint $table) {
            $table->uuid('uuid')->primary();
            $table->string('nome');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('autorizacao.grupo_empresarial_grupo');
    }
};
