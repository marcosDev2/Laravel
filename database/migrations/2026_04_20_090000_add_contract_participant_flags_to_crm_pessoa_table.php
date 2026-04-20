<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('crm.pessoa', function (Blueprint $table) {
            if (! Schema::hasColumn('crm.pessoa', 'fiador')) {
                $table->boolean('fiador')->default(false)->after('empresa');
            }

            if (! Schema::hasColumn('crm.pessoa', 'representante_legal')) {
                $table->boolean('representante_legal')->default(false)->after('fiador');
            }
        });
    }

    public function down(): void
    {
        Schema::table('crm.pessoa', function (Blueprint $table) {
            if (Schema::hasColumn('crm.pessoa', 'representante_legal')) {
                $table->dropColumn('representante_legal');
            }

            if (Schema::hasColumn('crm.pessoa', 'fiador')) {
                $table->dropColumn('fiador');
            }
        });
    }
};
