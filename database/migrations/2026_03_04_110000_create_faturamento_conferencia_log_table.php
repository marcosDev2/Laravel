<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faturamento.conferencia_log', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('lancamento_item_uuid');
            $table->uuid('usuario_uuid');
            $table->string('acao', 30);
            $table->jsonb('mudancas')->nullable();
            $table->timestamps();

            $table->index('lancamento_item_uuid', 'conferencia_log_lancamento_item_idx');
            $table->index('usuario_uuid', 'conferencia_log_usuario_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faturamento.conferencia_log');
    }
};
