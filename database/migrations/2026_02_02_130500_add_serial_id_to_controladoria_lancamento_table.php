<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('controladoria.lancamento', 'id')) {
            DB::statement('ALTER TABLE controladoria.lancamento ADD COLUMN id BIGSERIAL');
            DB::statement('CREATE UNIQUE INDEX controladoria_lancamento_id_unique ON controladoria.lancamento (id)');
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('controladoria.lancamento', 'id')) {
            DB::statement('DROP INDEX IF EXISTS controladoria_lancamento_id_unique');

            Schema::table('controladoria.lancamento', function (Blueprint $table) {
                $table->dropColumn('id');
            });
        }
    }
};
