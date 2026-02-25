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
        if (Schema::hasTable('autorizacao.permissao_grupo_permissao')) {
            return;
        }

        Schema::create('autorizacao.permissao_grupo_permissao', function (Blueprint $table) {
            $table->uuid('uuid')->primary();
            $table->uuid('grupo_uuid');
            $table->uuid('permissao_uuid');

            $table->foreign('grupo_uuid')
                ->references('uuid')
                ->on('autorizacao.permissao_grupo')
                ->onDelete('cascade');

            $table->foreign('permissao_uuid')
                ->references('uuid')
                ->on('autorizacao.permissao')
                ->onDelete('cascade');

            $table->unique(['grupo_uuid', 'permissao_uuid']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('autorizacao.permissao_grupo_permissao');
    }
};
