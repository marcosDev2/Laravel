<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('controladoria.saldo_inicial_conta', function (Blueprint $table) {
        $table->id();

            $table->foreignId('id_empresa')
                ->constrained('pessoa.empresa')
                ->cascadeOnDelete();

            $table->foreignId('plano_de_contas_id')
                ->constrained('controladoria.plano_de_contas')
                ->cascadeOnDelete();

            $table->decimal('saldo', 15, 2);
            $table->date('data_referencia');

            $table->timestamps();

            // garante 1 saldo por conta / empresa / data
            $table->unique(
                ['id_empresa', 'plano_de_contas_id', 'data_referencia'],
                'saldo_inicial_conta_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('controladoria.saldo_inicial_conta');
    }
};
