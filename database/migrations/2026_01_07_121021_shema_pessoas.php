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
        DB::statement('DROP SCHEMA IF EXISTS crm CASCADE');
        DB::statement('CREATE SCHEMA crm');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP SCHEMA IF EXISTS crm CASCADE');
    }
};
