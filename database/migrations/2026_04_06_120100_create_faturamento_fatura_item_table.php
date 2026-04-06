<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faturamento.fatura_item', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('fatura_uuid');
            $table->string('fato_gerador_tipo', 30);
            $table->uuid('lancamento_uuid')->nullable();
            $table->uuid('lancamento_item_uuid')->nullable();
            $table->uuid('operacao_uuid')->nullable();
            $table->uuid('tipo_documento_uuid')->nullable();
            $table->date('data_origem');
            $table->decimal('valor_origem', 15, 2)->default(0);
            $table->decimal('valor_taxa', 15, 2)->default(0);
            $table->decimal('valor_total', 15, 2)->default(0);
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->foreign('fatura_uuid')
                ->references('uuid')
                ->on('faturamento.fatura')
                ->cascadeOnDelete();

            $table->foreign('lancamento_uuid')
                ->references('uuid')
                ->on('lancamento.lancamento')
                ->nullOnDelete();

            $table->foreign('lancamento_item_uuid')
                ->references('uuid')
                ->on('lancamento.lancamento_item')
                ->nullOnDelete();

            $table->foreign('operacao_uuid')
                ->references('uuid')
                ->on('lancamento.operacoes')
                ->nullOnDelete();

            $table->foreign('tipo_documento_uuid')
                ->references('uuid')
                ->on('faturamento.tipo_documento')
                ->nullOnDelete();

            $table->index('fatura_uuid', 'fat_fatura_item_fatura_idx');
            $table->index('lancamento_item_uuid', 'fat_fatura_item_lanc_item_idx');
            $table->index('operacao_uuid', 'fat_fatura_item_operacao_idx');
            $table->index('fato_gerador_tipo', 'fat_fatura_item_tipo_idx');
        });

        DB::statement(<<<'SQL'
            ALTER TABLE faturamento.fatura_item
            ADD CONSTRAINT faturamento_fatura_item_fato_gerador_tipo_check
            CHECK (fato_gerador_tipo IN ('LANCAMENTO_ITEM', 'OPERACAO'))
        SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE faturamento.fatura_item
            ADD CONSTRAINT faturamento_fatura_item_origem_unica_check
            CHECK (
                (fato_gerador_tipo = 'LANCAMENTO_ITEM' AND lancamento_item_uuid IS NOT NULL AND operacao_uuid IS NULL)
                OR
                (fato_gerador_tipo = 'OPERACAO' AND operacao_uuid IS NOT NULL AND lancamento_item_uuid IS NULL)
            )
        SQL);

        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX faturamento_fatura_item_lancamento_item_unique_idx
            ON faturamento.fatura_item (lancamento_item_uuid)
            WHERE lancamento_item_uuid IS NOT NULL
        SQL);

        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX faturamento_fatura_item_operacao_unique_idx
            ON faturamento.fatura_item (operacao_uuid)
            WHERE operacao_uuid IS NOT NULL
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('faturamento.fatura_item');
    }
};
