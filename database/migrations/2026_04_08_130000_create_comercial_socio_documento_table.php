<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comercial.socio_documento', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('socio_pessoa_uuid');
            $table->string('tipo', 100);
            $table->uuid('usuario_uuid')->nullable();
            $table->string('pasta', 500);
            $table->string('nome_original', 255);
            $table->string('disk', 100);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('socio_pessoa_uuid')
                ->references('pessoa_uuid')
                ->on('crm.socio')
                ->restrictOnDelete();

            $table->foreign('usuario_uuid')
                ->references('uuid')
                ->on('auth.usuario')
                ->restrictOnDelete();

            $table->index('socio_pessoa_uuid', 'comercial_socio_documento_socio_uuid_idx');
            $table->index('tipo', 'comercial_socio_documento_tipo_idx');
        });

        DB::statement(
            'CREATE UNIQUE INDEX comercial_socio_documento_socio_tipo_unique_idx
             ON comercial.socio_documento (socio_pessoa_uuid, tipo)
             WHERE deleted_at IS NULL'
        );
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS comercial.comercial_socio_documento_socio_tipo_unique_idx');
        Schema::dropIfExists('comercial.socio_documento');
    }
};
