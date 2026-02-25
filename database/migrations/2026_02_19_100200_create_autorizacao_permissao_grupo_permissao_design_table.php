<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('autorizacao.permissao_grupo_permissao_design')) {
            return;
        }

        Schema::create('autorizacao.permissao_grupo_permissao_design', function (Blueprint $table) {
            $table->uuid('uuid')->primary();
            $table->uuid('grupo_uuid');
            $table->uuid('permissao_design_uuid');

            $table->foreign('grupo_uuid')
                ->references('uuid')
                ->on('autorizacao.permissao_grupo')
                ->onDelete('cascade');

            $table->foreign('permissao_design_uuid')
                ->references('uuid')
                ->on('autorizacao.permissao_design')
                ->onDelete('cascade');

            $table->unique(['grupo_uuid', 'permissao_design_uuid']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('autorizacao.permissao_grupo_permissao_design');
    }
};
