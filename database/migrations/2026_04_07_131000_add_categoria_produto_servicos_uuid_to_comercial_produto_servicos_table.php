<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comercial.produto_servicos', function (Blueprint $table) {
            $table->uuid('categoria_produto_servicos_uuid')->nullable();

            $table->foreign(
                'categoria_produto_servicos_uuid',
                'comercial_prod_serv_categoria_prod_serv_fk'
            )
                ->references('uuid')
                ->on('comercial.categoria_produto_servicos')
                ->restrictOnDelete();

            $table->index(
                'categoria_produto_servicos_uuid',
                'comercial_prod_serv_categoria_prod_serv_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::table('comercial.produto_servicos', function (Blueprint $table) {
            $table->dropForeign('comercial_prod_serv_categoria_prod_serv_fk');
            $table->dropIndex('comercial_prod_serv_categoria_prod_serv_idx');
            $table->dropColumn('categoria_produto_servicos_uuid');
        });
    }
};
