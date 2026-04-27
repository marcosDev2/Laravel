<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comercial.responsavel_alta_direcao', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->string('nome', 255);
            $table->boolean('ativo')->default(true);
            $table->string('telefone', 20)->nullable();
            $table->string('email', 255);
            $table->timestamps();
            $table->softDeletes();
        });

        DB::statement(
            'CREATE UNIQUE INDEX comercial_responsavel_alta_direcao_nome_unique_idx
             ON comercial.responsavel_alta_direcao (lower(nome))
             WHERE deleted_at IS NULL'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('comercial.responsavel_alta_direcao');
    }
};
