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
            if (! Schema::hasColumn('lancamento.lancamento_integracao', 'status_operacional')) {
                $table->string('status_operacional', 20)->nullable()->after('tipo_operacao_integracao');
            }

            if (! Schema::hasColumn('lancamento.lancamento_integracao', 'motivo_cancelamento')) {
                $table->text('motivo_cancelamento')->nullable()->after('status_operacional');
            }

            if (! Schema::hasColumn('lancamento.lancamento_integracao', 'protocolo_antt_cancelamento')) {
                $table->string('protocolo_antt_cancelamento', 60)->nullable()->after('motivo_cancelamento');
            }

            if (! Schema::hasColumn('lancamento.lancamento_integracao', 'resposta_antt_cancelamento')) {
                $table->jsonb('resposta_antt_cancelamento')->nullable()->after('payload_resposta_json');
            }

            if (! Schema::hasColumn('lancamento.lancamento_integracao', 'cancelado_em')) {
                $table->timestamp('cancelado_em')->nullable()->after('protocolo_antt_cancelamento');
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
                'cancelado_em',
                'resposta_antt_cancelamento',
                'protocolo_antt_cancelamento',
                'motivo_cancelamento',
                'status_operacional',
            ] as $column) {
                if (Schema::hasColumn('lancamento.lancamento_integracao', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
