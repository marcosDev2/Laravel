<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const SEQUENCE = 'controladoria.financeiro_fatura_serial_seq';
    private const UNIQUE_INDEX = 'fin_fat_serial_unique_idx';

    public function up(): void
    {
        DB::statement(sprintf('CREATE SEQUENCE IF NOT EXISTS %s START 1', self::SEQUENCE));

        Schema::table('controladoria.financeiro_fatura', function (Blueprint $table) {
            $table->unsignedBigInteger('serial')->nullable()->after('uuid');
        });

        DB::statement(sprintf(
            "UPDATE controladoria.financeiro_fatura SET serial = nextval('%s') WHERE serial IS NULL",
            self::SEQUENCE
        ));

        DB::statement(sprintf(
            "SELECT setval('%s', COALESCE((SELECT MAX(serial) FROM controladoria.financeiro_fatura), 0) + 1, false)",
            self::SEQUENCE
        ));

        DB::statement(sprintf(
            "ALTER TABLE controladoria.financeiro_fatura ALTER COLUMN serial SET DEFAULT nextval('%s')",
            self::SEQUENCE
        ));
        DB::statement('ALTER TABLE controladoria.financeiro_fatura ALTER COLUMN serial SET NOT NULL');

        Schema::table('controladoria.financeiro_fatura', function (Blueprint $table) {
            $table->unique('serial', self::UNIQUE_INDEX);
        });
    }

    public function down(): void
    {
        Schema::table('controladoria.financeiro_fatura', function (Blueprint $table) {
            $table->dropUnique(self::UNIQUE_INDEX);
            $table->dropColumn('serial');
        });

        DB::statement(sprintf('DROP SEQUENCE IF EXISTS %s', self::SEQUENCE));
    }
};
