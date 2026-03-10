<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('auth.usuario')) {
            return;
        }

        if (Schema::hasColumn('auth.usuario', 'status') && !Schema::hasColumn('auth.usuario', 'ativo')) {
            DB::statement('ALTER TABLE auth.usuario RENAME COLUMN status TO ativo');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('auth.usuario')) {
            return;
        }

        if (Schema::hasColumn('auth.usuario', 'ativo') && !Schema::hasColumn('auth.usuario', 'status')) {
            DB::statement('ALTER TABLE auth.usuario RENAME COLUMN ativo TO status');
        }
    }
};
