<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private const SEQUENCE = 'controladoria.financeiro_fatura_parcelamento_serial_seq';

    public function up(): void
    {
        DB::statement(sprintf('CREATE SEQUENCE IF NOT EXISTS %s START 1', self::SEQUENCE));

        Schema::table('controladoria.financeiro_fatura', function (Blueprint $table) {
            $table->unsignedBigInteger('parcelamento_serial')->nullable()->after('uuid');
        });

        DB::statement(<<<SQL
            WITH ranked AS (
                SELECT
                    uuid,
                    DENSE_RANK() OVER (ORDER BY COALESCE(NULLIF(documento, ''), uuid::text)) AS serial
                FROM controladoria.financeiro_fatura
            )
            UPDATE controladoria.financeiro_fatura AS ff
            SET parcelamento_serial = ranked.serial
            FROM ranked
            WHERE ranked.uuid = ff.uuid
        SQL);

        DB::statement(sprintf(
            "SELECT setval('%s', COALESCE((SELECT MAX(parcelamento_serial) FROM controladoria.financeiro_fatura), 0) + 1, false)",
            self::SEQUENCE
        ));

        DB::statement(sprintf(
            "ALTER TABLE controladoria.financeiro_fatura ALTER COLUMN parcelamento_serial SET DEFAULT nextval('%s')",
            self::SEQUENCE
        ));
        DB::statement('ALTER TABLE controladoria.financeiro_fatura ALTER COLUMN parcelamento_serial SET NOT NULL');

        Schema::table('controladoria.financeiro_fatura_anexos', function (Blueprint $table) {
            $table->unsignedBigInteger('parcelamento_serial')->nullable()->after('uuid');
        });

        DB::statement(<<<SQL
            UPDATE controladoria.financeiro_fatura_anexos AS a
            SET parcelamento_serial = ff.parcelamento_serial
            FROM controladoria.financeiro_fatura AS ff
            WHERE (
                a.documento IS NOT NULL
                AND ff.documento IS NOT NULL
                AND a.documento = ff.documento
            )
            OR (
                a.documento = ff.uuid::text
                AND (ff.documento IS NULL OR ff.documento = '')
            )
        SQL);

        DB::statement('ALTER TABLE controladoria.financeiro_fatura_anexos ALTER COLUMN parcelamento_serial SET NOT NULL');

        Schema::table('controladoria.financeiro_fatura_anexos', function (Blueprint $table) {
            $table->index('parcelamento_serial', 'fin_fat_anexos_parcelamento_serial_idx');
        });

        Schema::table('controladoria.financeiro_fatura_anotacoes', function (Blueprint $table) {
            $table->unsignedBigInteger('parcelamento_serial')->nullable()->after('uuid');
        });

        DB::statement(<<<SQL
            UPDATE controladoria.financeiro_fatura_anotacoes AS a
            SET parcelamento_serial = ff.parcelamento_serial
            FROM controladoria.financeiro_fatura AS ff
            WHERE (
                a.documento IS NOT NULL
                AND ff.documento IS NOT NULL
                AND a.documento = ff.documento
            )
            OR (
                a.documento = ff.uuid::text
                AND (ff.documento IS NULL OR ff.documento = '')
            )
        SQL);

        DB::statement('ALTER TABLE controladoria.financeiro_fatura_anotacoes ALTER COLUMN parcelamento_serial SET NOT NULL');

        Schema::table('controladoria.financeiro_fatura_anotacoes', function (Blueprint $table) {
            $table->index('parcelamento_serial', 'fin_fat_anotacoes_parcelamento_serial_idx');
        });
    }

    public function down(): void
    {
        Schema::table('controladoria.financeiro_fatura_anotacoes', function (Blueprint $table) {
            $table->dropIndex('fin_fat_anotacoes_parcelamento_serial_idx');
            $table->dropColumn('parcelamento_serial');
        });

        Schema::table('controladoria.financeiro_fatura_anexos', function (Blueprint $table) {
            $table->dropIndex('fin_fat_anexos_parcelamento_serial_idx');
            $table->dropColumn('parcelamento_serial');
        });

        DB::statement(sprintf('ALTER TABLE controladoria.financeiro_fatura ALTER COLUMN parcelamento_serial DROP DEFAULT'));
        DB::statement('ALTER TABLE controladoria.financeiro_fatura ALTER COLUMN parcelamento_serial DROP NOT NULL');

        Schema::table('controladoria.financeiro_fatura', function (Blueprint $table) {
            $table->dropColumn('parcelamento_serial');
        });

        DB::statement(sprintf('DROP SEQUENCE IF EXISTS %s', self::SEQUENCE));
    }
};
