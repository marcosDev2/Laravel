<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comercial.tipo_faturamento_dias', function (Blueprint $table) {
            $table->uuid('plano_pagamento_uuid')->nullable();

            $table->foreign('plano_pagamento_uuid')
                ->references('uuid')
                ->on('comercial.plano_pagamento')
                ->restrictOnDelete();
        });

        Schema::table('comercial.pipeline_produto_detalhe', function (Blueprint $table) {
            $table->dropForeign(['plano_pagamento_uuid']);
            $table->dropColumn('plano_pagamento_uuid');
        });

        Schema::table('faturamento.parametros_fatura', function (Blueprint $table) {
            $table->dropForeign(['plano_pagamento_uuid']);
            $table->dropColumn('plano_pagamento_uuid');
        });
    }

    public function down(): void
    {
        Schema::table('faturamento.parametros_fatura', function (Blueprint $table) {
            $table->uuid('plano_pagamento_uuid')->nullable();

            $table->foreign('plano_pagamento_uuid')
                ->references('uuid')
                ->on('comercial.plano_pagamento')
                ->restrictOnDelete();
        });

        Schema::table('comercial.pipeline_produto_detalhe', function (Blueprint $table) {
            $table->uuid('plano_pagamento_uuid')->nullable();

            $table->foreign('plano_pagamento_uuid')
                ->references('uuid')
                ->on('comercial.plano_pagamento')
                ->restrictOnDelete();
        });

        Schema::table('comercial.tipo_faturamento_dias', function (Blueprint $table) {
            $table->dropForeign(['plano_pagamento_uuid']);
            $table->dropColumn('plano_pagamento_uuid');
        });
    }
};
