<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('crm.pessoa_pix', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->uuid('pessoa_uuid')->index();
            $table->string('tipo_chave', 20);
            $table->string('chave', 255);
            $table->boolean('principal')->default(false);
            $table->boolean('ativo')->default(true);
            $table->string('observacao', 255)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['pessoa_uuid', 'tipo_chave'], 'crm_pessoa_pix_pessoa_tipo_idx');
            $table->foreign('pessoa_uuid', 'crm_pessoa_pix_pessoa_uuid_fk')
                ->references('uuid')
                ->on('crm.pessoa')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm.pessoa_pix');
    }
};
