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
        Schema::create('crm.dado_bancario', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->uuid('pessoa_uuid')->index();
            $table->uuid('banco_uuid')->nullable()->index();
            $table->string('agencia', 20);
            $table->string('conta', 30);
            $table->string('tipo_conta', 30); // Corrente, Poupança
            $table->boolean('principal')->default(false);
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('crm.dado_bancario');
    }
};
