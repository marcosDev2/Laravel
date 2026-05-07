<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lancamento.estorno_tokens', function (Blueprint $table): void {
            $table->uuid('uuid')->primary();
            $table->uuid('operacao_uuid')->index();
            $table->uuid('lancamento_item_uuid')->index();
            $table->uuid('lancamento_uuid')->index();
            $table->uuid('posto_pessoa_uuid')->index();
            $table->uuid('usuario_uuid')->nullable()->index();
            $table->string('produto_codigo', 40);
            $table->string('telefone', 20);
            $table->string('token_hash', 64);
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->unsignedSmallInteger('max_attempts')->default(5);
            $table->timestamp('expires_at')->index();
            $table->timestamp('consumed_at')->nullable();
            $table->timestamp('invalidated_at')->nullable();
            $table->uuid('consumed_by_uuid')->nullable()->index();
            $table->timestamps();

            $table->index(['operacao_uuid', 'posto_pessoa_uuid', 'created_at'], 'estorno_tokens_lookup_idx');
        });

        Schema::create('lancamento.estorno_logs', function (Blueprint $table): void {
            $table->uuid('uuid')->primary();
            $table->uuid('token_uuid')->nullable()->index();
            $table->uuid('operacao_uuid')->index();
            $table->uuid('lancamento_item_uuid')->index();
            $table->uuid('lancamento_uuid')->index();
            $table->uuid('posto_pessoa_uuid')->index();
            $table->uuid('usuario_uuid')->nullable()->index();
            $table->string('produto_codigo', 40);
            $table->text('motivo');
            $table->jsonb('contabil')->nullable();
            $table->jsonb('lancamento');
            $table->jsonb('operacao');
            $table->timestamp('estornado_em')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lancamento.estorno_logs');
        Schema::dropIfExists('lancamento.estorno_tokens');
    }
};
