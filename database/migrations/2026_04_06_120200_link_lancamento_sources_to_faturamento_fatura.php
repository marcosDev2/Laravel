<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('lancamento.lancamento_item')) {
            DB::statement('CREATE INDEX IF NOT EXISTS lanc_item_fatura_transp_idx ON lancamento.lancamento_item (fatura_transportadora_uuid)');
        }

        if (Schema::hasTable('lancamento.operacoes')) {
            DB::statement('CREATE INDEX IF NOT EXISTS operacoes_fatura_uuid_idx ON lancamento.operacoes (fatura_uuid)');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('lancamento.operacoes')) {
            DB::statement('DROP INDEX IF EXISTS lancamento.operacoes_fatura_uuid_idx');
        }

        if (Schema::hasTable('lancamento.lancamento_item')) {
            DB::statement('DROP INDEX IF EXISTS lancamento.lanc_item_fatura_transp_idx');
        }
    }
};
