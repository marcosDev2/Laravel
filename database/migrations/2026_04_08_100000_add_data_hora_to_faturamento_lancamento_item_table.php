<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE lancamento.lancamento_item ALTER COLUMN data TYPE timestamp WITHOUT TIME ZONE USING data::timestamp');
        DB::statement('UPDATE lancamento.lancamento_item SET data = created_at WHERE created_at IS NOT NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE lancamento.lancamento_item ALTER COLUMN data TYPE date USING data::date');
    }
};
