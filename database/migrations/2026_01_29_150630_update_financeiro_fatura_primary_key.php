<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("UPDATE controladoria.financeiro_fatura SET uuid = gen_random_uuid()::text WHERE uuid IS NULL OR uuid = ''");
        DB::statement('ALTER TABLE controladoria.financeiro_fatura ALTER COLUMN uuid TYPE uuid USING uuid::uuid');
        DB::statement('ALTER TABLE controladoria.financeiro_fatura ALTER COLUMN uuid SET NOT NULL');
        DB::statement('ALTER TABLE controladoria.financeiro_fatura ALTER COLUMN uuid SET DEFAULT gen_random_uuid()');

        DB::statement('ALTER TABLE controladoria.financeiro_fatura DROP CONSTRAINT IF EXISTS controladoria_financeiro_fatura_pkey');

        Schema::table('controladoria.financeiro_fatura', function (Blueprint $table) {
            $table->dropColumn('id');
        });

        DB::statement('ALTER TABLE controladoria.financeiro_fatura ADD PRIMARY KEY (uuid)');

    }

    public function down(): void
    {
        DB::statement('ALTER TABLE controladoria.financeiro_fatura DROP CONSTRAINT IF EXISTS controladoria_financeiro_fatura_pkey');

        DB::statement('ALTER TABLE controladoria.financeiro_fatura ADD COLUMN id bigserial');
        DB::statement('ALTER TABLE controladoria.financeiro_fatura ADD CONSTRAINT controladoria_financeiro_fatura_pkey PRIMARY KEY (id)');

        DB::statement('ALTER TABLE controladoria.financeiro_fatura ALTER COLUMN uuid DROP DEFAULT');
        DB::statement('ALTER TABLE controladoria.financeiro_fatura ALTER COLUMN uuid DROP NOT NULL');
        DB::statement('ALTER TABLE controladoria.financeiro_fatura ALTER COLUMN uuid TYPE varchar(255) USING uuid::text');
    }
};
