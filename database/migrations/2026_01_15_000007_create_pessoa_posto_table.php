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
        Schema::create('crm.posto', function (Blueprint $table) {
            $table->uuid('pessoa_uuid')->primary();
            $table->uuid('uuid')->unique();
            $table->uuid('rede_uuid')->nullable()->index();
            $table->uuid('bandeira_uuid')->nullable()->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('crm.posto');
    }
};
