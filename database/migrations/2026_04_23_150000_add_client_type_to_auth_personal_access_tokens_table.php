<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('auth.personal_access_tokens')) {
            return;
        }

        Schema::table('auth.personal_access_tokens', function (Blueprint $table): void {
            if (! Schema::hasColumn('auth.personal_access_tokens', 'client_type')) {
                $table->string('client_type', 20)->nullable()->after('contexto_pessoa_uuid');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('auth.personal_access_tokens')) {
            return;
        }

        Schema::table('auth.personal_access_tokens', function (Blueprint $table): void {
            if (Schema::hasColumn('auth.personal_access_tokens', 'client_type')) {
                $table->dropColumn('client_type');
            }
        });
    }
};
