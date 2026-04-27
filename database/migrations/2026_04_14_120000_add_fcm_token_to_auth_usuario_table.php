<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('auth.usuario', function (Blueprint $table) {
            if (! Schema::hasColumn('auth.usuario', 'fcm_token')) {
                $table->text('fcm_token')->nullable()->after('senha');
            }
        });
    }

    public function down(): void
    {
        Schema::table('auth.usuario', function (Blueprint $table) {
            if (Schema::hasColumn('auth.usuario', 'fcm_token')) {
                $table->dropColumn('fcm_token');
            }
        });
    }
};
