<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comercial.motivo_reprovacao', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->string('nome', 255);
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        DB::statement(
            'CREATE UNIQUE INDEX comercial_motivo_reprovacao_nome_unique_idx
             ON comercial.motivo_reprovacao (lower(nome))
             WHERE deleted_at IS NULL'
        );

        Schema::table('comercial.parecer_alta_direcao', function (Blueprint $table) {
            $table->uuid('motivo_reprovacao_uuid')->nullable();

            $table->foreign('motivo_reprovacao_uuid', 'comercial_parecer_alta_direcao_motivo_reprovacao_fk')
                ->references('uuid')
                ->on('comercial.motivo_reprovacao')
                ->restrictOnDelete();

            $table->index(
                'motivo_reprovacao_uuid',
                'comercial_parecer_alta_direcao_motivo_reprovacao_uuid_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::table('comercial.parecer_alta_direcao', function (Blueprint $table) {
            $table->dropForeign('comercial_parecer_alta_direcao_motivo_reprovacao_fk');
            $table->dropIndex('comercial_parecer_alta_direcao_motivo_reprovacao_uuid_idx');
            $table->dropColumn('motivo_reprovacao_uuid');
        });

        Schema::dropIfExists('comercial.motivo_reprovacao');
    }
};
