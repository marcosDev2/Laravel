<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comercial.pipeline_produto_detalhe', function (Blueprint $table) {
            $table->decimal('taxa_pagamento_agencia', 5, 2)->nullable()->after('taxa');
        });

        Schema::table('faturamento.parametros_fatura', function (Blueprint $table) {
            $table->decimal('taxa_pagamento_agencia', 5, 2)->nullable()->after('taxa');
        });
    }

    public function down(): void
    {
        Schema::table('faturamento.parametros_fatura', function (Blueprint $table) {
            $table->dropColumn('taxa_pagamento_agencia');
        });

        Schema::table('comercial.pipeline_produto_detalhe', function (Blueprint $table) {
            $table->dropColumn('taxa_pagamento_agencia');
        });
    }
};
