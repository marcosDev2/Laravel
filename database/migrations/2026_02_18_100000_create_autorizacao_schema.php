<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement('CREATE SCHEMA IF NOT EXISTS autorizacao');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Intentionally keep the schema to avoid accidental data loss.
    }
};
