<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Tabela de vínculo entre pessoa sócia e pessoa jurídica
     * Uma PJ pode ter vários sócios
     * Um sócio pode estar vinculado a várias PJs
     */
    public function up(): void
    {
        Schema::create('crm.socio_vinculo', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->uuid('pessoa_juridica_uuid')->index();
            $table->uuid('pessoa_socio_uuid')->index();
            $table->uuid('qualificacao_socio_uuid')->nullable()->index();
            $table->decimal('cota', 10, 4)->nullable();
            $table->timestamps();
            
            // Um sócio só pode estar vinculado uma vez à mesma PJ
            $table->unique(['pessoa_juridica_uuid', 'pessoa_socio_uuid']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('crm.socio_vinculo');
    }
};
