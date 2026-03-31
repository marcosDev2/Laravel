<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comercial.produto_servicos', function (Blueprint $table) {
            $table->string('codigo', 80)->nullable();
        });

        DB::statement(<<<'SQL'
            UPDATE comercial.produto_servicos
            SET codigo = CASE
                WHEN upper(nome) = 'CIOT' THEN 'CIOT'
                WHEN upper(nome) = 'DOCUMENTO DE FRETE' THEN 'FRETE'
                WHEN upper(nome) = 'FRETE DIGITAL' THEN 'FRETE_DIGITAL'
                ELSE upper(regexp_replace(nome, '[^A-Za-z0-9]+', '_', 'g'))
            END
            WHERE codigo IS NULL
        SQL);
    }

    public function down(): void
    {
        Schema::table('comercial.produto_servicos', function (Blueprint $table) {
            $table->dropColumn('codigo');
        });
    }
};
