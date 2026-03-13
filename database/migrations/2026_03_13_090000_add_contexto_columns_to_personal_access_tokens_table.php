<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('auth.personal_access_tokens')) {
            return;
        }

        Schema::table('auth.personal_access_tokens', function (Blueprint $table): void {
            if (!Schema::hasColumn('auth.personal_access_tokens', 'contexto_tipo_pessoa')) {
                $table->string('contexto_tipo_pessoa', 50)->nullable()->after('abilities');
            }

            if (!Schema::hasColumn('auth.personal_access_tokens', 'contexto_pessoa_uuid')) {
                $table->uuid('contexto_pessoa_uuid')->nullable()->after('contexto_tipo_pessoa');
                $table->index('contexto_pessoa_uuid', 'personal_access_tokens_contexto_pessoa_uuid_index');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('auth.personal_access_tokens')) {
            return;
        }

        Schema::table('auth.personal_access_tokens', function (Blueprint $table): void {
            if (Schema::hasColumn('auth.personal_access_tokens', 'contexto_pessoa_uuid')) {
                $table->dropIndex('personal_access_tokens_contexto_pessoa_uuid_index');
                $table->dropColumn('contexto_pessoa_uuid');
            }

            if (Schema::hasColumn('auth.personal_access_tokens', 'contexto_tipo_pessoa')) {
                $table->dropColumn('contexto_tipo_pessoa');
            }
        });
    }
};
