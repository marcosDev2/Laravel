<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('autorizacao.usuario_permissao_design_negada')) {
            return;
        }

        Schema::create('autorizacao.usuario_permissao_design_negada', function (Blueprint $table) {
            $table->uuid('uuid')->primary();
            $table->uuid('usuario_uuid');
            $table->uuid('permissao_design_uuid');

            $table->foreign('usuario_uuid')
                ->references('uuid')
                ->on('auth.usuario')
                ->onDelete('cascade');

            $table->foreign('permissao_design_uuid')
                ->references('uuid')
                ->on('autorizacao.permissao_design')
                ->onDelete('cascade');

            $table->unique(['usuario_uuid', 'permissao_design_uuid']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('autorizacao.usuario_permissao_design_negada');
    }
};
