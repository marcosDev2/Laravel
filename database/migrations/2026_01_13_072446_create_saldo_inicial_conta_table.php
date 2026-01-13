<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('controladoria.saldo_inicial_conta', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('empresa_plano_de_contas_id');

            $table->decimal('saldo', 15, 2);
            $table->date('data_referencia');

            $table->timestamps();

            $table->unique(
                ['empresa_plano_de_contas_id', 'data_referencia'],
                'saldo_inicial_unique'
            );

            $table->foreign('empresa_plano_de_contas_id')
                ->references('id')
                ->on('controladoria.empresa_plano_de_contas')
                ->cascadeOnDelete();

            $table->softDeletes();

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('controladoria.saldo_inicial_conta');
    }
};
