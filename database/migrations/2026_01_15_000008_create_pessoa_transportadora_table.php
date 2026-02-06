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
        Schema::create('crm.transportadora', function (Blueprint $table) {
            $table->uuid('pessoa_uuid')->primary();
            $table->uuid('uuid')->unique();
            $table->uuid('tms_uuid')->nullable()->index();
            $table->string('rntrc', 20)->nullable();
            $table->boolean('separar_fatura')->default(false);
            $table->boolean('enviar_protocolo')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('crm.transportadora');
    }
};
