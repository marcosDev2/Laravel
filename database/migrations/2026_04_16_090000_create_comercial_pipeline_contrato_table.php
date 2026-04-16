<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comercial.pipeline_contrato', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('pipeline_uuid')->unique('comercial_pipeline_contrato_pipeline_uuid_unique');
            $table->string('envelope_id', 120)->unique('comercial_pipeline_contrato_envelope_id_unique');
            $table->string('status', 20);
            $table->string('arquivo_path', 500);
            $table->timestamp('assinado_em')->nullable();
            $table->timestamps();

            $table->foreign('pipeline_uuid')
                ->references('uuid')
                ->on('comercial.pipeline')
                ->restrictOnDelete();
        });

        DB::statement(
            "ALTER TABLE comercial.pipeline_contrato
             ADD CONSTRAINT comercial_pipeline_contrato_status_check
             CHECK (status IN ('sent', 'delivered', 'completed', 'declined'))"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('comercial.pipeline_contrato');
    }
};
