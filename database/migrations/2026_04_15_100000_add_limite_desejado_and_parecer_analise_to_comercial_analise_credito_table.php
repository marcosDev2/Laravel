<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comercial.analise_credito', function (Blueprint $table) {
            $table->decimal('limite_desejado', 15, 2)->nullable()->after('analise_contabil');
            $table->string('parecer_analise', 20)->nullable()->after('limite_desejado');
        });

        DB::statement(
            "ALTER TABLE comercial.analise_credito
             ADD CONSTRAINT comercial_analise_credito_parecer_analise_check
             CHECK (parecer_analise IS NULL OR parecer_analise IN ('APROVADO', 'REPROVADO'))"
        );
    }

    public function down(): void
    {
        DB::statement(
            'ALTER TABLE comercial.analise_credito
             DROP CONSTRAINT IF EXISTS comercial_analise_credito_parecer_analise_check'
        );

        Schema::table('comercial.analise_credito', function (Blueprint $table) {
            $table->dropColumn(['limite_desejado', 'parecer_analise']);
        });
    }
};
