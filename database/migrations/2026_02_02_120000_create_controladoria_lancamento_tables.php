<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('controladoria.lancamento', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('empresa_uuid');
            $table->uuid('pessoa_uuid')->nullable();
            $table->decimal('valor', 15, 2);
            $table->date('data_lancamento');
            $table->string('documento', 120)->nullable();
            $table->timestamps();

            $table->foreign('empresa_uuid')
                ->references('uuid')
                ->on('pessoa.empresa')
                ->restrictOnDelete();

            $table->foreign('pessoa_uuid')
                ->references('uuid')
                ->on('pessoa.pessoa')
                ->nullOnDelete();
        });

        Schema::create('controladoria.lancamento_detalhado', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('lancamento_uuid');
            $table->uuid('historico_uuid')->nullable();
            $table->uuid('conta_debito_uuid');
            $table->uuid('conta_credito_uuid');
            $table->decimal('valor', 15, 2);
            $table->uuid('centro_custo_uuid')->nullable();
            $table->uuid('conta_fluxo_uuid')->nullable();
            $table->timestamps();

            $table->foreign('lancamento_uuid')
                ->references('uuid')
                ->on('controladoria.lancamento')
                ->cascadeOnDelete();

            $table->foreign('historico_uuid')
                ->references('uuid')
                ->on('controladoria.historico')
                ->nullOnDelete();

            $table->foreign('conta_debito_uuid')
                ->references('uuid')
                ->on('controladoria.plano_de_contas')
                ->restrictOnDelete();

            $table->foreign('conta_credito_uuid')
                ->references('uuid')
                ->on('controladoria.plano_de_contas')
                ->restrictOnDelete();

            $table->foreign('centro_custo_uuid')
                ->references('uuid')
                ->on('controladoria.centro_de_custo')
                ->nullOnDelete();

            $table->foreign('conta_fluxo_uuid')
                ->references('uuid')
                ->on('controladoria.plano_de_contas')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('controladoria.lancamento_detalhado');
        Schema::dropIfExists('controladoria.lancamento');
    }
};
