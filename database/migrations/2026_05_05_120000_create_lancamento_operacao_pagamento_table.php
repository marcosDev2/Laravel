<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lancamento.operacao_pagamento', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('operacao_uuid')->unique();
            $table->string('tipo_pagamento', 30);
            $table->uuid('pessoa_pix_uuid')->nullable();
            $table->uuid('dado_bancario_uuid')->nullable();
            $table->string('pix_tipo_chave', 20)->nullable();
            $table->string('pix_chave', 255)->nullable();
            $table->uuid('banco_uuid')->nullable();
            $table->string('agencia', 20)->nullable();
            $table->string('conta', 30)->nullable();
            $table->string('tipo_conta', 30)->nullable();
            $table->string('favorecido_nome', 255)->nullable();
            $table->string('favorecido_documento', 20)->nullable();
            $table->timestamps();

            $table->foreign('operacao_uuid', 'lancamento_operacao_pagamento_operacao_uuid_fk')
                ->references('uuid')
                ->on('lancamento.operacoes')
                ->cascadeOnDelete();

            $table->foreign('pessoa_pix_uuid', 'lancamento_operacao_pagamento_pessoa_pix_uuid_fk')
                ->references('uuid')
                ->on('crm.pessoa_pix')
                ->nullOnDelete();

            $table->foreign('dado_bancario_uuid', 'lancamento_operacao_pagamento_dado_bancario_uuid_fk')
                ->references('uuid')
                ->on('crm.dado_bancario')
                ->nullOnDelete();

            $table->foreign('banco_uuid', 'lancamento_operacao_pagamento_banco_uuid_fk')
                ->references('uuid')
                ->on('crm.banco')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lancamento.operacao_pagamento');
    }
};
