<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comercial.plano_pagamento', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->boolean('ativo')->default(true);
            $table->string('nome', 255);
            $table->unsignedInteger('parcela_quantidade');
            $table->unsignedInteger('parcela_prazo');
            $table->timestamps();
            $table->softDeletes();
        });

        DB::statement(
            'CREATE UNIQUE INDEX comercial_plano_pagamento_nome_unique_idx
             ON comercial.plano_pagamento (lower(nome))
             WHERE deleted_at IS NULL'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('comercial.plano_pagamento');
    }
};
