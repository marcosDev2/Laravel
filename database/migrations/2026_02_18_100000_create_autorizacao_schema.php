<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Recreate the schema to avoid stale tables when running migrate:fresh on PostgreSQL.
        DB::statement('DROP SCHEMA IF EXISTS autorizacao CASCADE');
        DB::statement('CREATE SCHEMA autorizacao');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP SCHEMA IF EXISTS autorizacao CASCADE');
    }
};
