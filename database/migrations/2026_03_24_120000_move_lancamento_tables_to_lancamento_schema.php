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

        DB::statement('CREATE SCHEMA IF NOT EXISTS lancamento');

        $this->moveTable('faturamento', 'lancamento', 'lancamento');
        $this->moveTable('faturamento', 'lancamento', 'lancamento_item');
        $this->moveTable('faturamento', 'lancamento', 'operacoes');
        $this->moveTable('faturamento', 'lancamento', 'lancamento_anexos');
        $this->moveTable('controladoria', 'lancamento', 'lancamento_detalhado');
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $this->moveTable('lancamento', 'faturamento', 'operacoes');
        $this->moveTable('lancamento', 'faturamento', 'lancamento_item');
        $this->moveTable('lancamento', 'faturamento', 'lancamento');
        $this->moveTable('lancamento', 'faturamento', 'lancamento_anexos');
        $this->moveTable('lancamento', 'controladoria', 'lancamento_detalhado');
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
