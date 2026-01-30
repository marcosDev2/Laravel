<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('controladoria.financeiro_fatura_anotacoes', function (Blueprint $table) {
            $table->uuid('uuid')->nullable()->after('id');
        });

        DB::statement('UPDATE controladoria.financeiro_fatura_anotacoes SET uuid = gen_random_uuid() WHERE uuid IS NULL');

        DB::statement('ALTER TABLE controladoria.financeiro_fatura_anotacoes ALTER COLUMN uuid SET NOT NULL');
        DB::statement('ALTER TABLE controladoria.financeiro_fatura_anotacoes ALTER COLUMN uuid SET DEFAULT gen_random_uuid()');

        Schema::table('controladoria.financeiro_fatura_anotacoes', function (Blueprint $table) {
            $table->dropForeign(['fatura_id']);
        });

        DB::statement('ALTER TABLE controladoria.financeiro_fatura_anotacoes DROP CONSTRAINT IF EXISTS financeiro_fatura_anotacoes_pkey');

        Schema::table('controladoria.financeiro_fatura_anotacoes', function (Blueprint $table) {
            $table->dropColumn(['fatura_id', 'id']);
        });

        DB::statement('ALTER TABLE controladoria.financeiro_fatura_anotacoes ADD PRIMARY KEY (uuid)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE controladoria.financeiro_fatura_anotacoes DROP CONSTRAINT IF EXISTS financeiro_fatura_anotacoes_pkey');

        DB::statement('ALTER TABLE controladoria.financeiro_fatura_anotacoes ADD COLUMN id bigserial');
        DB::statement('ALTER TABLE controladoria.financeiro_fatura_anotacoes ADD CONSTRAINT financeiro_fatura_anotacoes_pkey PRIMARY KEY (id)');

        Schema::table('controladoria.financeiro_fatura_anotacoes', function (Blueprint $table) {
            $table->unsignedBigInteger('fatura_id')->after('id');
        });

        DB::statement('ALTER TABLE controladoria.financeiro_fatura_anotacoes ALTER COLUMN fatura_id SET NOT NULL');

        Schema::table('controladoria.financeiro_fatura_anotacoes', function (Blueprint $table) {
            $table->foreign('fatura_id')
                ->references('id')
                ->on('controladoria.financeiro_fatura')
                ->cascadeOnDelete();
        });

        Schema::table('controladoria.financeiro_fatura_anotacoes', function (Blueprint $table) {
            $table->dropColumn(['uuid']);
        });
    }
};
