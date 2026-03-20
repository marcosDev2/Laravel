<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comercial.pipeline_documento_tipo', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->string('nome', 255);
            $table->boolean('somente_transportadora')->default(false);
            $table->unsignedInteger('ordem')->default(1);
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('ordem', 'comercial_pipeline_documento_tipo_ordem_idx');
            $table->index('somente_transportadora', 'comercial_pipeline_documento_tipo_transportadora_idx');
        });

        Schema::create('comercial.pipeline_documento', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('pipeline_uuid');
            $table->uuid('pipeline_documento_tipo_uuid');
            $table->uuid('usuario_uuid')->nullable();
            $table->string('pasta', 500);
            $table->string('nome_original', 255);
            $table->string('disk', 100);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('pipeline_uuid')
                ->references('uuid')
                ->on('comercial.pipeline')
                ->restrictOnDelete();

            $table->foreign('pipeline_documento_tipo_uuid')
                ->references('uuid')
                ->on('comercial.pipeline_documento_tipo')
                ->restrictOnDelete();

            $table->foreign('usuario_uuid')
                ->references('uuid')
                ->on('auth.usuario')
                ->restrictOnDelete();

            $table->index('pipeline_uuid', 'comercial_pipeline_documento_pipeline_uuid_idx');
            $table->index('pipeline_documento_tipo_uuid', 'comercial_pipeline_documento_tipo_uuid_idx');
            $table->index('usuario_uuid', 'comercial_pipeline_documento_usuario_uuid_idx');
        });

        DB::statement(
            'CREATE UNIQUE INDEX comercial_pipeline_documento_tipo_nome_unique_idx
             ON comercial.pipeline_documento_tipo (lower(nome))
             WHERE deleted_at IS NULL'
        );

        DB::statement(
            'CREATE UNIQUE INDEX comercial_pipeline_documento_pipeline_tipo_unique_idx
             ON comercial.pipeline_documento (pipeline_uuid, pipeline_documento_tipo_uuid)
             WHERE deleted_at IS NULL'
        );
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS comercial.comercial_pipeline_documento_pipeline_tipo_unique_idx');
        DB::statement('DROP INDEX IF EXISTS comercial.comercial_pipeline_documento_tipo_nome_unique_idx');

        Schema::dropIfExists('comercial.pipeline_documento');
        Schema::dropIfExists('comercial.pipeline_documento_tipo');
    }
};
