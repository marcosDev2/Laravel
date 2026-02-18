<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('controladoria.plano_de_contas', function (Blueprint $table) {
            $table->string('indice_cosif', 30)->nullable()->after('indice');
            $table->string('indice_contabilidade', 30)->nullable()->after('indice_cosif');
        });
    }

    public function down(): void
    {
        Schema::table('controladoria.plano_de_contas', function (Blueprint $table) {
            $table->dropColumn(['indice_cosif', 'indice_contabilidade']);
        });
    }
};
