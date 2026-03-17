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
        if (Schema::hasTable('autorizacao.grupo_empresarial')) {
            return;
        }

        Schema::create('autorizacao.grupo_empresarial', function (Blueprint $table) {
            $table->uuid('uuid')->primary();
            $table->uuid('pessoa_uuid');
            $table->uuid('grupo_empresarial_uuid');
            $table->timestamps();

            $table->foreign('grupo_empresarial_uuid')
                ->references('uuid')
                ->on('autorizacao.grupo_empresarial_grupo')
                ->onDelete('cascade');

            $table->unique(
                ['grupo_empresarial_uuid', 'pessoa_uuid'],
                'grupo_empresarial_uuid_pessoa_uuid_unique'
            );
            $table->index('pessoa_uuid', 'grupo_empresarial_pessoa_uuid_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('autorizacao.grupo_empresarial');
    }
};
