<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("UPDATE controladoria.centro_de_custo SET uuid = gen_random_uuid()::text WHERE uuid IS NULL OR uuid = ''");
        DB::statement('ALTER TABLE controladoria.centro_de_custo ALTER COLUMN uuid TYPE uuid USING uuid::uuid');
        DB::statement('ALTER TABLE controladoria.centro_de_custo ALTER COLUMN uuid SET NOT NULL');
        DB::statement('ALTER TABLE controladoria.centro_de_custo ALTER COLUMN uuid SET DEFAULT gen_random_uuid()');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE controladoria.centro_de_custo ALTER COLUMN uuid DROP DEFAULT');
        DB::statement('ALTER TABLE controladoria.centro_de_custo ALTER COLUMN uuid DROP NOT NULL');
        DB::statement('ALTER TABLE controladoria.centro_de_custo ALTER COLUMN uuid TYPE varchar(70) USING uuid::text');
    }
};
