<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::connection('pgsql_audit')->statement(
            'ALTER TABLE system_logs ALTER COLUMN user_id TYPE uuid USING user_id::text::uuid'
        );
    }

    public function down(): void
    {
        DB::connection('pgsql_audit')->statement(
            'ALTER TABLE system_logs ALTER COLUMN user_id TYPE bigint USING user_id::text::bigint'
        );
    }
};
