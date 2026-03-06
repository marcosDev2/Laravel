<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE faturamento.lancamento_item DROP CONSTRAINT IF EXISTS faturamento_lancamento_item_transportadora_uuid_foreign');
        DB::statement('
            UPDATE faturamento.lancamento_item li
               SET transportadora_uuid = t.pessoa_uuid
              FROM crm.empresa e
              JOIN crm.transportadora t ON t.pessoa_uuid = e.pessoa_uuid
             WHERE li.transportadora_uuid = e.uuid
        ');
        DB::statement('
            UPDATE faturamento.lancamento_item li
               SET transportadora_uuid = NULL
             WHERE li.transportadora_uuid IS NOT NULL
               AND NOT EXISTS (
                   SELECT 1
                     FROM crm.transportadora t
                    WHERE t.pessoa_uuid = li.transportadora_uuid
               )
        ');
        DB::statement('ALTER TABLE faturamento.lancamento_item ADD CONSTRAINT faturamento_lancamento_item_transportadora_uuid_foreign FOREIGN KEY (transportadora_uuid) REFERENCES crm.transportadora (pessoa_uuid) ON DELETE SET NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE faturamento.lancamento_item DROP CONSTRAINT IF EXISTS faturamento_lancamento_item_transportadora_uuid_foreign');
        DB::statement('
            UPDATE faturamento.lancamento_item li
               SET transportadora_uuid = e.uuid
              FROM crm.empresa e
             WHERE li.transportadora_uuid = e.pessoa_uuid
        ');
        DB::statement('ALTER TABLE faturamento.lancamento_item ADD CONSTRAINT faturamento_lancamento_item_transportadora_uuid_foreign FOREIGN KEY (transportadora_uuid) REFERENCES crm.empresa (uuid) ON DELETE SET NULL');
    }
};
