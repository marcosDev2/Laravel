<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('autorizacao.permissao_design')) {
            return;
        }

        Schema::create('autorizacao.permissao_design', function (Blueprint $table) {
            $table->uuid('uuid')->primary();
            $table->string('slug')->unique(); // ex: FINANCEIRO_BTN_EXCLUIR
            $table->string('descricao')->nullable(); // ex: Botão de excluir faturas
            $table->string('modulo')->nullable(); // ex: FINANCEIRO, CRM
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('autorizacao.permissao_design');
    }
};
