<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lancamento.integracao_acesso', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('transportadora_uuid');
            $table->uuid('produto_uuid');
            $table->boolean('ativo')->default(true);
            $table->jsonb('parametros')->default(DB::raw("'{}'::jsonb"));
            $table->timestamps();

            $table->foreign('transportadora_uuid')
                ->references('pessoa_uuid')
                ->on('crm.transportadora')
                ->restrictOnDelete();

            $table->foreign('produto_uuid')
                ->references('uuid')
                ->on('comercial.produto_servicos')
                ->restrictOnDelete();

            $table->unique(['transportadora_uuid', 'produto_uuid'], 'integracao_acesso_transportadora_produto_unique');
        });

        Schema::create('lancamento.integracao_acesso_emitente', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('integracao_acesso_uuid');
            $table->uuid('empresa_uuid');
            $table->timestamps();

            $table->foreign('integracao_acesso_uuid')
                ->references('uuid')
                ->on('lancamento.integracao_acesso')
                ->cascadeOnDelete();

            $table->foreign('empresa_uuid')
                ->references('uuid')
                ->on('crm.empresa')
                ->cascadeOnDelete();

            $table->unique(
                ['integracao_acesso_uuid', 'empresa_uuid'],
                'integracao_acesso_emitente_unique'
            );
        });

        if (Schema::hasTable('lancamento.lancamento_detalhado_ciot')) {
            Schema::table('lancamento.lancamento_detalhado_ciot', function (Blueprint $table) {
                $table->foreign('integracao_acesso_uuid')
                    ->references('uuid')
                    ->on('lancamento.integracao_acesso')
                    ->nullOnDelete();

                $table->foreign('contratante_transportadora_uuid')
                    ->references('pessoa_uuid')
                    ->on('crm.transportadora')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('lancamento.lancamento_detalhado_ciot')) {
            Schema::table('lancamento.lancamento_detalhado_ciot', function (Blueprint $table) {
                $table->dropForeign(['integracao_acesso_uuid']);
                $table->dropForeign(['contratante_transportadora_uuid']);
            });
        }

        Schema::dropIfExists('lancamento.integracao_acesso_emitente');
        Schema::dropIfExists('lancamento.integracao_acesso');
    }
};
