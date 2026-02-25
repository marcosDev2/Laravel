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
        if (!Schema::hasTable('auth.usuario')) {
            Schema::create('auth.usuario', function (Blueprint $table) {
                $table->uuid('uuid')->primary();
                $table->uuid('pessoa_uuid')->nullable();
                $table->string('email')->unique();
                $table->string('nome');
                $table->string('cpf', 11)->unique();
                $table->string('senha');
                $table->boolean('status')->default(true);
                $table->unsignedBigInteger('usuario_permissao_grupo_id')->nullable();
                $table->unsignedBigInteger('usuario_permissao_negada_id')->nullable();
            });
        }

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('auth.usuario');
    }
};
