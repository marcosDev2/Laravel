<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lancamento.integracao_tokens', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('pessoa_uuid_transportadora');
            $table->uuid('tms_uuid');
            $table->text('token_hash');
            $table->string('token_prefix', 32);
            $table->boolean('ativo')->default(true);
            $table->uuid('created_by')->nullable();
            $table->uuid('invalidated_by')->nullable();
            $table->timestamp('invalidated_at')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();

            $table->foreign('pessoa_uuid_transportadora')
                ->references('pessoa_uuid')
                ->on('crm.transportadora')
                ->restrictOnDelete();

            $table->foreign('tms_uuid')
                ->references('uuid')
                ->on('crm.tms')
                ->restrictOnDelete();

            $table->foreign('created_by')
                ->references('uuid')
                ->on('auth.usuario')
                ->nullOnDelete();

            $table->foreign('invalidated_by')
                ->references('uuid')
                ->on('auth.usuario')
                ->nullOnDelete();

            $table->unique('token_hash', 'integracao_tokens_token_hash_unique');
            $table->index('pessoa_uuid_transportadora', 'integracao_tokens_transportadora_index');
            $table->index('tms_uuid', 'integracao_tokens_tms_index');
            $table->index('ativo', 'integracao_tokens_ativo_index');
        });

        Schema::create('lancamento.integracao_token_produtos', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('integracao_token_uuid');
            $table->uuid('produto_uuid');
            $table->timestamps();

            $table->foreign('integracao_token_uuid')
                ->references('uuid')
                ->on('lancamento.integracao_tokens')
                ->cascadeOnDelete();

            $table->foreign('produto_uuid')
                ->references('uuid')
                ->on('comercial.produto_servicos')
                ->restrictOnDelete();

            $table->unique(
                ['integracao_token_uuid', 'produto_uuid'],
                'integracao_token_produtos_token_produto_unique'
            );
        });

        if (Schema::hasTable('lancamento.lancamento_integracao')) {
            Schema::table('lancamento.lancamento_integracao', function (Blueprint $table): void {
                $table->uuid('integracao_token_uuid')->nullable()->after('integracao_acesso_uuid');

                $table->foreign('integracao_token_uuid')
                    ->references('uuid')
                    ->on('lancamento.integracao_tokens')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('lancamento.lancamento_integracao')
            && Schema::hasColumn('lancamento.lancamento_integracao', 'integracao_token_uuid')) {
            Schema::table('lancamento.lancamento_integracao', function (Blueprint $table): void {
                $table->dropForeign(['integracao_token_uuid']);
                $table->dropColumn('integracao_token_uuid');
            });
        }

        Schema::dropIfExists('lancamento.integracao_token_produtos');
        Schema::dropIfExists('lancamento.integracao_tokens');
    }
};
