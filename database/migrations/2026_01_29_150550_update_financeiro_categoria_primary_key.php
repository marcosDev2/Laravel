<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE controladoria.financeiro_categoria DROP CONSTRAINT IF EXISTS controladoria_financeiro_categoria_pkey');

        Schema::table('controladoria.financeiro_categoria', function (Blueprint $table) {
            $table->dropColumn('id');
        });

        DB::statement('ALTER TABLE controladoria.financeiro_categoria ADD PRIMARY KEY (uuid)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE controladoria.financeiro_categoria DROP CONSTRAINT IF EXISTS controladoria_financeiro_categoria_pkey');

        DB::statement('ALTER TABLE controladoria.financeiro_categoria ADD COLUMN id bigserial');
        DB::statement('ALTER TABLE controladoria.financeiro_categoria ADD CONSTRAINT controladoria_financeiro_categoria_pkey PRIMARY KEY (id)');

    }
};
