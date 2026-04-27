<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('CREATE SCHEMA IF NOT EXISTS controladoria');

        $this->moveTable('lancamento', 'controladoria', 'lancamento_detalhado');
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('CREATE SCHEMA IF NOT EXISTS lancamento');

        $this->moveTable('controladoria', 'lancamento', 'lancamento_detalhado');
    }

    private function moveTable(string $sourceSchema, string $targetSchema, string $table): void
    {
        $source = "{$sourceSchema}.{$table}";
        $target = "{$targetSchema}.{$table}";

        if (! Schema::hasTable($source) || Schema::hasTable($target)) {
            return;
        }

        DB::statement("ALTER TABLE {$source} SET SCHEMA {$targetSchema}");
    }
};
