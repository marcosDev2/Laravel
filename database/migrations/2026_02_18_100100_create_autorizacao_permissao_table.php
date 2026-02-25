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
        if (Schema::hasTable('autorizacao.permissao')) {
            return;
        }

        Schema::create('autorizacao.permissao', function (Blueprint $table) {
            $table->uuid('uuid')->primary();
            $table->string('base');
            $table->string('metodo');
            $table->string('campo')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('autorizacao.permissao');
    }
};
