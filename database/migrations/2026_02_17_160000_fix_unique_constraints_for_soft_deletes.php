<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Drop existing unique constraints
        DB::statement('ALTER TABLE auth.usuario DROP CONSTRAINT IF EXISTS auth_usuario_cpf_unique');
        DB::statement('ALTER TABLE auth.usuario DROP CONSTRAINT IF EXISTS auth_usuario_email_unique');

        // Create partial unique indexes that ignore soft-deleted rows
        DB::statement('CREATE UNIQUE INDEX auth_usuario_cpf_unique ON auth.usuario(cpf) WHERE deleted_at IS NULL');
        DB::statement('CREATE UNIQUE INDEX auth_usuario_email_unique ON auth.usuario(email) WHERE deleted_at IS NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop partial unique indexes
        DB::statement('DROP INDEX IF EXISTS auth.auth_usuario_cpf_unique');
        DB::statement('DROP INDEX IF EXISTS auth.auth_usuario_email_unique');

        // Recreate standard unique constraints
        DB::statement('ALTER TABLE auth.usuario ADD CONSTRAINT auth_usuario_cpf_unique UNIQUE (cpf)');
        DB::statement('ALTER TABLE auth.usuario ADD CONSTRAINT auth_usuario_email_unique UNIQUE (email)');
    }
};
