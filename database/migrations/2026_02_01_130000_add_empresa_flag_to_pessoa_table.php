<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pessoa.pessoa', function (Blueprint $table) {
            $table->boolean('empresa')->default(false)->after('socio');
        });

        // Atualizar a flag empresa para pessoas que já têm registro na tabela pessoa.empresa
        DB::statement('
            UPDATE pessoa.pessoa AS p
            SET empresa = true
            FROM pessoa.empresa AS e
            WHERE e.pessoa_id = p.id
        ');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pessoa.pessoa', function (Blueprint $table) {
            $table->dropColumn('empresa');
        });
    }
};
