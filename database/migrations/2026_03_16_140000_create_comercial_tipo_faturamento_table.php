<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comercial.tipo_faturamento', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->boolean('ativo')->default(true);
            $table->string('nome', 255);
            $table->string('origem', 20);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('comercial.tipo_faturamento_dias', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('tipo_faturamento_uuid');
            $table->unsignedInteger('dias');
            $table->timestamps();

            $table->foreign('tipo_faturamento_uuid')
                ->references('uuid')
                ->on('comercial.tipo_faturamento')
                ->restrictOnDelete();

            $table->unique(
                ['tipo_faturamento_uuid', 'dias'],
                'comercial_tipo_faturamento_dias_unique_idx'
            );
        });

        Schema::create('comercial.tipo_faturamento_execucao_dias', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('tipo_faturamento_dia_uuid');
            $table->unsignedInteger('dias');
            $table->timestamps();

            $table->foreign('tipo_faturamento_dia_uuid')
                ->references('uuid')
                ->on('comercial.tipo_faturamento_dias')
                ->restrictOnDelete();

            $table->unique(
                ['tipo_faturamento_dia_uuid', 'dias'],
                'comercial_tipo_faturamento_exec_dias_unique_idx'
            );
        });

        DB::statement(
            'CREATE UNIQUE INDEX comercial_tipo_faturamento_nome_origem_unique_idx
             ON comercial.tipo_faturamento (lower(nome), origem)
             WHERE deleted_at IS NULL'
        );

        DB::statement(
            "ALTER TABLE comercial.tipo_faturamento
             ADD CONSTRAINT comercial_tipo_faturamento_origem_check
             CHECK (origem IN ('EMISSAO', 'CONSUMO'))"
        );

        DB::statement(
            'ALTER TABLE comercial.tipo_faturamento_dias
             ADD CONSTRAINT comercial_tipo_faturamento_dias_range_check
             CHECK (dias BETWEEN 1 AND 7)'
        );

        DB::statement(
            'ALTER TABLE comercial.tipo_faturamento_execucao_dias
             ADD CONSTRAINT comercial_tipo_faturamento_exec_dias_range_check
             CHECK (dias BETWEEN 1 AND 7)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('comercial.tipo_faturamento_execucao_dias');
        Schema::dropIfExists('comercial.tipo_faturamento_dias');
        Schema::dropIfExists('comercial.tipo_faturamento');
    }
};
