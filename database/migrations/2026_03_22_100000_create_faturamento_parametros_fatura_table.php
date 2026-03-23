<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faturamento.parametros_fatura', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('pessoa_uuid');
            $table->uuid('plano_pagamento_uuid');
            $table->uuid('produto_servicos_uuid');
            $table->uuid('tipo_faturamento_uuid');
            $table->decimal('taxa', 5, 2);
            $table->boolean('ativo')->default(true);

            $table->foreign('pessoa_uuid')
                ->references('uuid')
                ->on('crm.pessoa')
                ->restrictOnDelete();

            $table->foreign('plano_pagamento_uuid')
                ->references('uuid')
                ->on('comercial.plano_pagamento')
                ->restrictOnDelete();

            $table->foreign('produto_servicos_uuid')
                ->references('uuid')
                ->on('comercial.produto_servicos')
                ->restrictOnDelete();

            $table->foreign('tipo_faturamento_uuid')
                ->references('uuid')
                ->on('comercial.tipo_faturamento')
                ->restrictOnDelete();

            $table->index(
                ['pessoa_uuid', 'produto_servicos_uuid', 'ativo'],
                'faturamento_parametros_fatura_pessoa_produto_ativo_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faturamento.parametros_fatura');
    }
};
