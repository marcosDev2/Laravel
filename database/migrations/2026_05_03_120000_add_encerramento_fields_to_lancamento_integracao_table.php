<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lancamento.lancamento_integracao')) {
            return;
        }

        Schema::table('lancamento.lancamento_integracao', function (Blueprint $table): void {
            if (! Schema::hasColumn('lancamento.lancamento_integracao', 'protocolo_antt_encerramento')) {
                $table->string('protocolo_antt_encerramento', 60)->nullable()->after('protocolo_antt_cancelamento');
            }

            if (! Schema::hasColumn('lancamento.lancamento_integracao', 'dados_encerramento')) {
                $table->jsonb('dados_encerramento')->nullable()->after('resposta_antt_cancelamento');
            }

            if (! Schema::hasColumn('lancamento.lancamento_integracao', 'resposta_antt_encerramento')) {
                $table->jsonb('resposta_antt_encerramento')->nullable()->after('dados_encerramento');
            }

            if (! Schema::hasColumn('lancamento.lancamento_integracao', 'encerrado_em')) {
                $table->timestamp('encerrado_em')->nullable()->after('cancelado_em');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('lancamento.lancamento_integracao')) {
            return;
        }

        Schema::table('lancamento.lancamento_integracao', function (Blueprint $table): void {
            foreach ([
                'encerrado_em',
                'resposta_antt_encerramento',
                'dados_encerramento',
                'protocolo_antt_encerramento',
            ] as $column) {
                if (Schema::hasColumn('lancamento.lancamento_integracao', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
