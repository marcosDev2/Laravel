<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement('ALTER TABLE auth.usuario ALTER COLUMN cpf TYPE varchar(14)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE auth.usuario ALTER COLUMN cpf TYPE varchar(11)');
    }
};
