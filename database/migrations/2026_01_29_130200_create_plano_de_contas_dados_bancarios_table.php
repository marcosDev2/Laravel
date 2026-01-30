<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('controladoria.plano_de_contas_dados_bancarios', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('plano_de_contas_uuid');
            $table->uuid('banco_uuid');
            $table->string('agencia', 20)->nullable();
            $table->string('agencia_digito', 5)->nullable();
            $table->string('conta', 30)->nullable();
            $table->string('conta_digito', 5)->nullable();
            $table->date('data_saldo_inicial')->nullable();
            $table->decimal('saldo_inicial', 15, 2)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('plano_de_contas_uuid')
                ->references('uuid')
                ->on('controladoria.plano_de_contas')
                ->cascadeOnDelete();

            $table->foreign('banco_uuid')
                ->references('uuid')
                ->on('pessoa.banco')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('controladoria.plano_de_contas_dados_bancarios');
    }
};
