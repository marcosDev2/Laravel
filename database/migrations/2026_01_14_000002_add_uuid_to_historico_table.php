<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('controladoria.historico', function (Blueprint $table) {
            $table->uuid('uuid')->default(DB::raw('gen_random_uuid()'))->unique()->after('id');
        });
    }

    public function down(): void
    {
        Schema::table('controladoria.historico', function (Blueprint $table) {
            $table->dropColumn('uuid');
        });
    }
};
