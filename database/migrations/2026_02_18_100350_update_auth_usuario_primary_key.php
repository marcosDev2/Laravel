<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('auth.usuario')) {
            return;
        }

        $hasUuidColumn = Schema::hasColumn('auth.usuario', 'uuid');

        if (! $hasUuidColumn && Schema::hasColumn('auth.usuario', 'id')) {
            DB::statement('ALTER TABLE auth.usuario RENAME COLUMN id TO uuid');
            $hasUuidColumn = true;
        }

        if (! Schema::hasColumn('auth.usuario', 'pessoa_uuid') && Schema::hasColumn('auth.usuario', 'pessoa_id')) {
            DB::statement('ALTER TABLE auth.usuario RENAME COLUMN pessoa_id TO pessoa_uuid');
        }

        if ($hasUuidColumn) {
            DB::statement("ALTER TABLE auth.usuario ALTER COLUMN uuid SET DEFAULT gen_random_uuid()");
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('auth.usuario')) {
            return;
        }

        if (Schema::hasColumn('auth.usuario', 'uuid')) {
            DB::statement('ALTER TABLE auth.usuario ALTER COLUMN uuid DROP DEFAULT');
        }

        if (! Schema::hasColumn('auth.usuario', 'id') && Schema::hasColumn('auth.usuario', 'uuid')) {
            DB::statement('ALTER TABLE auth.usuario RENAME COLUMN uuid TO id');
        }

        if (! Schema::hasColumn('auth.usuario', 'pessoa_id') && Schema::hasColumn('auth.usuario', 'pessoa_uuid')) {
            DB::statement('ALTER TABLE auth.usuario RENAME COLUMN pessoa_uuid TO pessoa_id');
        }
    }
};
