<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lancamento.documento_digital_consumo_tokens', function (Blueprint $table): void {
            $table->uuid('uuid')->primary();
            $table->uuid('lancamento_uuid')->index();
            $table->uuid('posto_pessoa_uuid')->index();
            $table->uuid('usuario_uuid')->nullable()->index();
            $table->string('produto_codigo', 40);
            $table->string('telefone', 20);
            $table->string('token_hash', 64);
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->unsignedSmallInteger('max_attempts')->default(5);
            $table->timestamp('expires_at')->index();
            $table->timestamp('validated_at')->nullable();
            $table->timestamp('consumed_at')->nullable();
            $table->timestamp('invalidated_at')->nullable();
            $table->uuid('consumed_by_uuid')->nullable()->index();
            $table->timestamps();

            $table->index(['lancamento_uuid', 'posto_pessoa_uuid', 'created_at'], 'digital_consumo_tokens_lookup_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lancamento.documento_digital_consumo_tokens');
    }
};
