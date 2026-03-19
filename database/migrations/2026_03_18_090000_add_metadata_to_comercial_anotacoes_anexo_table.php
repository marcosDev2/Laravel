<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comercial.anotacoes_anexo', function (Blueprint $table) {
            $table->string('tipo', 20)->nullable();
            $table->text('referencia_inline')->nullable();
            $table->string('nome_original')->nullable();
            $table->string('disk', 100)->nullable();
        });

        $defaultDisk = str_replace("'", "''", (string) config('filesystems.default'));

        DB::statement(
            "UPDATE comercial.anotacoes_anexo
             SET tipo = COALESCE(NULLIF(tipo, ''), 'anexo'),
                 nome_original = COALESCE(NULLIF(nome_original, ''), regexp_replace(pasta, '^.*/', '')),
                 disk = COALESCE(NULLIF(disk, ''), '{$defaultDisk}')"
        );

        DB::statement("ALTER TABLE comercial.anotacoes_anexo ALTER COLUMN tipo SET DEFAULT 'anexo'");
        DB::statement('ALTER TABLE comercial.anotacoes_anexo ALTER COLUMN tipo SET NOT NULL');
        DB::statement('ALTER TABLE comercial.anotacoes_anexo ALTER COLUMN nome_original SET NOT NULL');
        DB::statement('ALTER TABLE comercial.anotacoes_anexo ALTER COLUMN disk SET NOT NULL');

        DB::statement(
            'CREATE UNIQUE INDEX comercial_anotacoes_anexo_referencia_inline_unique_idx
             ON comercial.anotacoes_anexo (anotacoes_uuid, referencia_inline)
             WHERE referencia_inline IS NOT NULL'
        );
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS comercial.comercial_anotacoes_anexo_referencia_inline_unique_idx');

        Schema::table('comercial.anotacoes_anexo', function (Blueprint $table) {
            $table->dropColumn([
                'tipo',
                'referencia_inline',
                'nome_original',
                'disk',
            ]);
        });
    }
};
