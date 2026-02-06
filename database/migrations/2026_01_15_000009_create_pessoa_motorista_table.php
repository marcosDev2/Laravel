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
        Schema::create('crm.motorista', function (Blueprint $table) {
            $table->uuid('pessoa_uuid')->primary();
            $table->uuid('uuid')->unique();
            $table->string('cnh', 20)->nullable();
            $table->date('cnh_validade')->nullable();
            $table->date('toxicologico_validade')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('crm.motorista');
    }
};
