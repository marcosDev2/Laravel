<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comercial.pipeline_sla_funil', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->unsignedSmallInteger('funil');
            $table->unsignedSmallInteger('dias');
            $table->timestamps();

            $table->unique('funil', 'comercial_pipeline_sla_funil_funil_unique');
        });

        DB::statement(
            'ALTER TABLE comercial.pipeline_sla_funil
             ADD CONSTRAINT comercial_pipeline_sla_funil_funil_check
             CHECK (funil BETWEEN 1 AND 8)'
        );

        DB::statement(
            'ALTER TABLE comercial.pipeline_sla_funil
             ADD CONSTRAINT comercial_pipeline_sla_funil_dias_check
             CHECK (dias > 0)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('comercial.pipeline_sla_funil');
    }
};
