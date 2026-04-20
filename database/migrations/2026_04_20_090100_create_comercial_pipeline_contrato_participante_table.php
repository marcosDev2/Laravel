<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comercial.pipeline_contrato_participante', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('pipeline_uuid')->index();
            $table->uuid('pessoa_uuid')->index();
            $table->string('tipo', 30);
            $table->string('nome', 200);
            $table->string('cpf_cnpj', 20);
            $table->string('email', 200);
            $table->timestamps();

            $table->foreign('pipeline_uuid')
                ->references('uuid')
                ->on('comercial.pipeline')
                ->restrictOnDelete();

            $table->foreign('pessoa_uuid')
                ->references('uuid')
                ->on('crm.pessoa')
                ->restrictOnDelete();

            $table->index(['pipeline_uuid', 'tipo'], 'pipeline_contrato_participante_pipeline_tipo_idx');
        });

        DB::statement(
            "ALTER TABLE comercial.pipeline_contrato_participante
             ADD CONSTRAINT comercial_pipeline_contrato_participante_tipo_check
             CHECK (tipo IN ('FIADOR', 'REPRESENTANTE_LEGAL'))"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('comercial.pipeline_contrato_participante');
    }
};
