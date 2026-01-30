<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('controladoria.financeiro_fatura_anotacoes', function (Blueprint $table) {
            $table->string('documento')->nullable()->after('fatura_id');
            $table->index('documento', 'financeiro_fatura_anotacoes_documento_idx');
        });

        DB::statement('
            UPDATE controladoria.financeiro_fatura_anotacoes AS a
            SET documento = f.documento
            FROM controladoria.financeiro_fatura AS f
            WHERE f.id = a.fatura_id
        ');
    }

    public function down(): void
    {
        Schema::table('controladoria.financeiro_fatura_anotacoes', function (Blueprint $table) {
            $table->dropIndex('financeiro_fatura_anotacoes_documento_idx');
            $table->dropColumn('documento');
        });
    }
};
