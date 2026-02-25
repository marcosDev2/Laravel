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
        if (Schema::hasTable('autorizacao.usuario_permissao_grupo')) {
            return;
        }

        Schema::create('autorizacao.usuario_permissao_grupo', function (Blueprint $table) {
            $table->uuid('uuid')->primary();
            $table->uuid('usuario_uuid');
            $table->uuid('grupo_uuid');

            $table->foreign('usuario_uuid')
                ->references('uuid')
                ->on('auth.usuario')
                ->onDelete('cascade');

            $table->foreign('grupo_uuid')
                ->references('uuid')
                ->on('autorizacao.permissao_grupo')
                ->onDelete('cascade');

            $table->unique(['usuario_uuid', 'grupo_uuid']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('autorizacao.usuario_permissao_grupo');
    }
};
