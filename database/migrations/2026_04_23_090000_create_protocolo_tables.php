<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('protocolo.lote')) {
            Schema::create('protocolo.lote', function (Blueprint $table) {
                $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
                $table->string('codigo', 80)->unique();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('protocolo.protocolo')) {
            Schema::create('protocolo.protocolo', function (Blueprint $table) {
                $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
                $table->uuid('lote_uuid');
                $table->string('codigo', 80)->nullable();
                $table->string('barcode', 20)->nullable()->index();
                $table->boolean('recepcao')->default(false);
                $table->timestamp('data_recepcao')->nullable();
                $table->boolean('pre_triagem')->default(false);
                $table->boolean('triagem')->default(false);
                $table->timestamp('data_triagem')->nullable();
                $table->boolean('expedicao')->default(false);
                $table->timestamp('data_expedicao')->nullable();
                $table->uuid('pessoa_remetente_uuid')->nullable();
                $table->uuid('pessoa_destinatario_uuid')->nullable();
                $table->boolean('cancelado')->default(false);
                $table->timestamp('data_criacao')->nullable();
                $table->boolean('despacho')->default(false);
                $table->timestamp('data_despacho')->nullable();
                $table->boolean('finalizado')->default(false);
                $table->text('observacao')->nullable();
                $table->timestamps();

                $table->foreign('lote_uuid', 'protocolo_protocolo_lote_uuid_foreign')
                    ->references('uuid')
                    ->on('protocolo.lote')
                    ->restrictOnDelete();

                $table->foreign('pessoa_remetente_uuid', 'protocolo_protocolo_pessoa_remetente_uuid_foreign')
                    ->references('uuid')
                    ->on('crm.pessoa')
                    ->restrictOnDelete();

                $table->foreign('pessoa_destinatario_uuid', 'protocolo_protocolo_pessoa_destinatario_uuid_foreign')
                    ->references('uuid')
                    ->on('crm.pessoa')
                    ->restrictOnDelete();

                $table->index('lote_uuid', 'protocolo_protocolo_lote_uuid_idx');
                $table->index('pessoa_remetente_uuid', 'protocolo_protocolo_pessoa_remetente_uuid_idx');
                $table->index('pessoa_destinatario_uuid', 'protocolo_protocolo_pessoa_destinatario_uuid_idx');
            });
        }

        if (! Schema::hasTable('protocolo.protocolo_lancamento')) {
            Schema::create('protocolo.protocolo_lancamento', function (Blueprint $table) {
                $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
                $table->uuid('protocolo_uuid');
                $table->uuid('lancamento_uuid');
                $table->uuid('produto_servicos_uuid');
                $table->boolean('conferido')->default(false);
                $table->timestamp('data_conferido')->nullable();
                $table->string('status_conferencia', 50)->nullable();
                $table->text('justificativa_rejeicao')->nullable();
                $table->uuid('usuario_conferente_uuid')->nullable();
                $table->text('observacao')->nullable();
                $table->boolean('adicionado_manualmente')->default(false);
                $table->boolean('pre_expedicao')->default(false);
                $table->boolean('existe')->default(false);
                $table->boolean('expedicao_aproms')->default(false);
                $table->timestamps();

                $table->foreign('protocolo_uuid', 'protocolo_protocolo_lancamento_protocolo_uuid_foreign')
                    ->references('uuid')
                    ->on('protocolo.protocolo')
                    ->restrictOnDelete();

                $table->foreign('lancamento_uuid', 'protocolo_protocolo_lancamento_lancamento_uuid_foreign')
                    ->references('uuid')
                    ->on('lancamento.lancamento')
                    ->restrictOnDelete();

                $table->foreign('produto_servicos_uuid', 'protocolo_protocolo_lancamento_produto_servicos_uuid_foreign')
                    ->references('uuid')
                    ->on('comercial.produto_servicos')
                    ->restrictOnDelete();

                $table->foreign('usuario_conferente_uuid', 'protocolo_protocolo_lancamento_usuario_conferente_uuid_foreign')
                    ->references('uuid')
                    ->on('auth.usuario')
                    ->restrictOnDelete();

                $table->index('protocolo_uuid', 'protocolo_protocolo_lancamento_protocolo_uuid_idx');
                $table->index('lancamento_uuid', 'protocolo_protocolo_lancamento_lancamento_uuid_idx');
                $table->index('produto_servicos_uuid', 'protocolo_protocolo_lancamento_produto_servicos_uuid_idx');
                $table->index('usuario_conferente_uuid', 'protocolo_protocolo_lancamento_usuario_conferente_uuid_idx');
            });
        }

        if (! Schema::hasTable('protocolo.recepcao_protocolo')) {
            Schema::create('protocolo.recepcao_protocolo', function (Blueprint $table) {
                $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
                $table->uuid('protocolo_uuid');
                $table->string('nome_entregador', 255)->nullable();
                $table->string('documento_entregador', 20)->nullable();
                $table->boolean('avariado')->default(false);
                $table->text('obs_avaria')->nullable();
                $table->string('via_recebimento', 100)->nullable();
                $table->string('numero_registro', 100)->nullable();
                $table->timestamps();

                $table->foreign('protocolo_uuid', 'protocolo_recepcao_protocolo_protocolo_uuid_foreign')
                    ->references('uuid')
                    ->on('protocolo.protocolo')
                    ->restrictOnDelete();

                $table->unique('protocolo_uuid', 'protocolo_recepcao_protocolo_protocolo_uuid_unique');
            });
        }

        if (! Schema::hasTable('protocolo.despacho_protocolo')) {
            Schema::create('protocolo.despacho_protocolo', function (Blueprint $table) {
                $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
                $table->uuid('protocolo_uuid');
                $table->uuid('usuario_uuid');
                $table->timestamps();

                $table->foreign('protocolo_uuid', 'protocolo_despacho_protocolo_protocolo_uuid_foreign')
                    ->references('uuid')
                    ->on('protocolo.protocolo')
                    ->restrictOnDelete();

                $table->foreign('usuario_uuid', 'protocolo_despacho_protocolo_usuario_uuid_foreign')
                    ->references('uuid')
                    ->on('auth.usuario')
                    ->restrictOnDelete();

                $table->unique('protocolo_uuid', 'protocolo_despacho_protocolo_protocolo_uuid_unique');
                $table->index('usuario_uuid', 'protocolo_despacho_protocolo_usuario_uuid_idx');
            });
        }

        $this->ensureProtocolConstraints();
    }

    public function down(): void
    {
        Schema::dropIfExists('protocolo.despacho_protocolo');
        Schema::dropIfExists('protocolo.recepcao_protocolo');
        Schema::dropIfExists('protocolo.protocolo_lancamento');
        Schema::dropIfExists('protocolo.protocolo');
        Schema::dropIfExists('protocolo.lote');
    }

    private function ensureProtocolConstraints(): void
    {
        $this->addForeignKeyIfMissing(
            'protocolo.protocolo',
            'protocolo_protocolo_lote_uuid_foreign',
            'ALTER TABLE protocolo.protocolo ADD CONSTRAINT protocolo_protocolo_lote_uuid_foreign FOREIGN KEY (lote_uuid) REFERENCES protocolo.lote(uuid) ON DELETE RESTRICT'
        );

        $this->addForeignKeyIfMissing(
            'protocolo.protocolo',
            'protocolo_protocolo_pessoa_remetente_uuid_foreign',
            'ALTER TABLE protocolo.protocolo ADD CONSTRAINT protocolo_protocolo_pessoa_remetente_uuid_foreign FOREIGN KEY (pessoa_remetente_uuid) REFERENCES crm.pessoa(uuid) ON DELETE RESTRICT'
        );

        $this->addForeignKeyIfMissing(
            'protocolo.protocolo',
            'protocolo_protocolo_pessoa_destinatario_uuid_foreign',
            'ALTER TABLE protocolo.protocolo ADD CONSTRAINT protocolo_protocolo_pessoa_destinatario_uuid_foreign FOREIGN KEY (pessoa_destinatario_uuid) REFERENCES crm.pessoa(uuid) ON DELETE RESTRICT'
        );

        $this->addForeignKeyIfMissing(
            'protocolo.protocolo_lancamento',
            'protocolo_protocolo_lancamento_protocolo_uuid_foreign',
            'ALTER TABLE protocolo.protocolo_lancamento ADD CONSTRAINT protocolo_protocolo_lancamento_protocolo_uuid_foreign FOREIGN KEY (protocolo_uuid) REFERENCES protocolo.protocolo(uuid) ON DELETE RESTRICT'
        );

        $this->addForeignKeyIfMissing(
            'protocolo.protocolo_lancamento',
            'protocolo_protocolo_lancamento_lancamento_uuid_foreign',
            'ALTER TABLE protocolo.protocolo_lancamento ADD CONSTRAINT protocolo_protocolo_lancamento_lancamento_uuid_foreign FOREIGN KEY (lancamento_uuid) REFERENCES lancamento.lancamento(uuid) ON DELETE RESTRICT'
        );

        $this->addForeignKeyIfMissing(
            'protocolo.protocolo_lancamento',
            'protocolo_protocolo_lancamento_produto_servicos_uuid_foreign',
            'ALTER TABLE protocolo.protocolo_lancamento ADD CONSTRAINT protocolo_protocolo_lancamento_produto_servicos_uuid_foreign FOREIGN KEY (produto_servicos_uuid) REFERENCES comercial.produto_servicos(uuid) ON DELETE RESTRICT'
        );

        $this->addForeignKeyIfMissing(
            'protocolo.protocolo_lancamento',
            'protocolo_protocolo_lancamento_usuario_conferente_uuid_foreign',
            'ALTER TABLE protocolo.protocolo_lancamento ADD CONSTRAINT protocolo_protocolo_lancamento_usuario_conferente_uuid_foreign FOREIGN KEY (usuario_conferente_uuid) REFERENCES auth.usuario(uuid) ON DELETE RESTRICT'
        );

        $this->addForeignKeyIfMissing(
            'protocolo.recepcao_protocolo',
            'protocolo_recepcao_protocolo_protocolo_uuid_foreign',
            'ALTER TABLE protocolo.recepcao_protocolo ADD CONSTRAINT protocolo_recepcao_protocolo_protocolo_uuid_foreign FOREIGN KEY (protocolo_uuid) REFERENCES protocolo.protocolo(uuid) ON DELETE RESTRICT'
        );

        $this->addForeignKeyIfMissing(
            'protocolo.despacho_protocolo',
            'protocolo_despacho_protocolo_protocolo_uuid_foreign',
            'ALTER TABLE protocolo.despacho_protocolo ADD CONSTRAINT protocolo_despacho_protocolo_protocolo_uuid_foreign FOREIGN KEY (protocolo_uuid) REFERENCES protocolo.protocolo(uuid) ON DELETE RESTRICT'
        );

        $this->addForeignKeyIfMissing(
            'protocolo.despacho_protocolo',
            'protocolo_despacho_protocolo_usuario_uuid_foreign',
            'ALTER TABLE protocolo.despacho_protocolo ADD CONSTRAINT protocolo_despacho_protocolo_usuario_uuid_foreign FOREIGN KEY (usuario_uuid) REFERENCES auth.usuario(uuid) ON DELETE RESTRICT'
        );
    }

    private function addForeignKeyIfMissing(string $table, string $constraint, string $sql): void
    {
        if (! DB::table('information_schema.table_constraints')
            ->where('table_schema', strtok($table, '.'))
            ->where('table_name', substr(strrchr($table, '.'), 1))
            ->where('constraint_name', $constraint)
            ->exists()) {
            DB::statement($sql);
        }
    }
};
