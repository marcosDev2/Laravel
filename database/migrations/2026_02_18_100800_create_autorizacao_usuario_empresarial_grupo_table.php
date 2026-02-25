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
        if (Schema::hasTable('autorizacao.usuario_empresarial_grupo')) {
            return;
        }

        Schema::create('autorizacao.usuario_empresarial_grupo', function (Blueprint $table) {
            $table->uuid('uuid')->primary();
            $table->uuid('usuario_uuid');
            $table->uuid('grupo_empresarial_uuid');
            $table->timestamps();

            $table->foreign('usuario_uuid')
                ->references('uuid')
                ->on('auth.usuario')
                ->onDelete('cascade');

            $table->foreign('grupo_empresarial_uuid')
                ->references('uuid')
                ->on('autorizacao.grupo_empresarial_grupo')
                ->onDelete('cascade');

            $table->unique(['usuario_uuid', 'grupo_empresarial_uuid']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('autorizacao.usuario_empresarial_grupo');
    }
};
