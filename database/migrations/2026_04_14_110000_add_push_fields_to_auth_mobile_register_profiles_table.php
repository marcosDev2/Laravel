<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('auth.mobile_register_profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('auth.mobile_register_profiles', 'push_token')) {
                $table->text('push_token')->nullable()->after('observacao_analise');
            }

            if (! Schema::hasColumn('auth.mobile_register_profiles', 'push_token_updated_at')) {
                $table->timestamp('push_token_updated_at')->nullable()->after('push_token');
            }
        });
    }

    public function down(): void
    {
        Schema::table('auth.mobile_register_profiles', function (Blueprint $table) {
            if (Schema::hasColumn('auth.mobile_register_profiles', 'push_token_updated_at')) {
                $table->dropColumn('push_token_updated_at');
            }

            if (Schema::hasColumn('auth.mobile_register_profiles', 'push_token')) {
                $table->dropColumn('push_token');
            }
        });
    }
};
