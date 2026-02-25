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
        if (Schema::hasTable('autorizacao.pessoa_juridica_negada')) {
            return;
        }

        Schema::create('autorizacao.pessoa_juridica_negada', function (Blueprint $table) {
            $table->uuid('uuid')->primary();
            $table->uuid('pessoa_uuid');
            $table->uuid('usuario_uuid');
            $table->timestamps();

            $table->foreign('usuario_uuid')
                ->references('uuid')
                ->on('auth.usuario')
                ->onDelete('cascade');

            $table->unique(['pessoa_uuid', 'usuario_uuid']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('autorizacao.pessoa_juridica_negada');
    }
};
