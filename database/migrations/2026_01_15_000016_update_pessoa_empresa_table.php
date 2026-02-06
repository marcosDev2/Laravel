<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     * Nota: Esta migration foi desativada pois pessoa_id foi substituído por pessoa_uuid
     */
    public function up(): void
    {
        // Nada a fazer - pessoa_uuid é usado agora
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Nada a fazer
    }
};
