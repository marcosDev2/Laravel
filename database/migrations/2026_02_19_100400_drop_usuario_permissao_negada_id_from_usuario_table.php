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
        Schema::connection('pgsql')->table('auth.usuario', function (Blueprint $table) {
            if (Schema::connection('pgsql')->hasColumn('auth.usuario', 'usuario_permissao_negada_id')) {
                $table->dropColumn('usuario_permissao_negada_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('pgsql')->table('auth.usuario', function (Blueprint $table) {
            $table->string('usuario_permissao_negada_id')->nullable();
        });
    }
};
