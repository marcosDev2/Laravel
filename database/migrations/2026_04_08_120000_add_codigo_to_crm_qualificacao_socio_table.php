<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('crm.qualificacao_socio', 'codigo')) {
            Schema::table('crm.qualificacao_socio', function (Blueprint $table) {
                $table->string('codigo', 10)->nullable()->after('uuid');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('crm.qualificacao_socio', 'codigo')) {
            Schema::table('crm.qualificacao_socio', function (Blueprint $table) {
                $table->dropColumn('codigo');
            });
        }
    }
};
