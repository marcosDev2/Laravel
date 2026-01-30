<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('controladoria.operacao_padrao_empresa', function (Blueprint $table) {
            $table->uuid('operacao_padrao_uuid')->nullable()->after('operacao_padrao_id');
            $table->uuid('empresa_uuid')->nullable()->after('empresa_id');
            $table->uuid('historico_uuid')->nullable()->after('historico_id');
            $table->uuid('historico_conta_debito_uuid')->nullable()->after('historico_conta_debito_id');
            $table->uuid('historico_conta_credito_uuid')->nullable()->after('historico_conta_credito_id');
            $table->uuid('conta_fluxo_uuid')->nullable()->after('conta_fluxo_id');
            $table->uuid('centro_de_custo_uuid')->nullable()->after('centro_de_custo_id');
        });

        DB::statement('
            UPDATE controladoria.operacao_padrao_empresa AS ope
            SET operacao_padrao_uuid = op.uuid
            FROM controladoria.operacao_padrao AS op
            WHERE op.id = ope.operacao_padrao_id
        ');

        DB::statement('
            UPDATE controladoria.operacao_padrao_empresa AS ope
            SET empresa_uuid = emp.uuid
            FROM pessoa.empresa AS emp
            WHERE emp.id = ope.empresa_id
        ');

        DB::statement('
            UPDATE controladoria.operacao_padrao_empresa AS ope
            SET historico_uuid = h.uuid
            FROM controladoria.historico AS h
            WHERE h.id = ope.historico_id
        ');

        DB::statement('
            UPDATE controladoria.operacao_padrao_empresa AS ope
            SET historico_conta_debito_uuid = p.uuid
            FROM controladoria.plano_de_contas AS p
            WHERE p.id = ope.historico_conta_debito_id
        ');

        DB::statement('
            UPDATE controladoria.operacao_padrao_empresa AS ope
            SET historico_conta_credito_uuid = p.uuid
            FROM controladoria.plano_de_contas AS p
            WHERE p.id = ope.historico_conta_credito_id
        ');

        DB::statement('
            UPDATE controladoria.operacao_padrao_empresa AS ope
            SET conta_fluxo_uuid = p.uuid
            FROM controladoria.plano_de_contas AS p
            WHERE p.id = ope.conta_fluxo_id
        ');

        DB::statement('
            UPDATE controladoria.operacao_padrao_empresa AS ope
            SET centro_de_custo_uuid = cc.uuid
            FROM controladoria.centro_de_custo AS cc
            WHERE cc.id = ope.centro_de_custo_id
        ');

        DB::statement('ALTER TABLE controladoria.operacao_padrao_empresa ALTER COLUMN operacao_padrao_uuid SET NOT NULL');
        DB::statement('ALTER TABLE controladoria.operacao_padrao_empresa ALTER COLUMN empresa_uuid SET NOT NULL');
        DB::statement('ALTER TABLE controladoria.operacao_padrao_empresa ALTER COLUMN historico_uuid SET NOT NULL');

        Schema::table('controladoria.operacao_padrao_empresa', function (Blueprint $table) {
            $table->foreign('operacao_padrao_uuid')
                ->references('uuid')
                ->on('controladoria.operacao_padrao')
                ->cascadeOnDelete();
            $table->foreign('empresa_uuid')
                ->references('uuid')
                ->on('pessoa.empresa')
                ->cascadeOnDelete();
            $table->foreign('historico_uuid')
                ->references('uuid')
                ->on('controladoria.historico')
                ->cascadeOnDelete();
            $table->foreign('historico_conta_debito_uuid')
                ->references('uuid')
                ->on('controladoria.plano_de_contas')
                ->nullOnDelete();
            $table->foreign('historico_conta_credito_uuid')
                ->references('uuid')
                ->on('controladoria.plano_de_contas')
                ->nullOnDelete();
            $table->foreign('conta_fluxo_uuid')
                ->references('uuid')
                ->on('controladoria.plano_de_contas')
                ->nullOnDelete();
            $table->foreign('centro_de_custo_uuid')
                ->references('uuid')
                ->on('controladoria.centro_de_custo')
                ->nullOnDelete();
        });

        Schema::table('controladoria.operacao_padrao_empresa', function (Blueprint $table) {
            $table->dropUnique('operacao_padrao_empresa_unique');
            $table->dropForeign(['operacao_padrao_id']);
            $table->dropForeign(['empresa_id']);
            $table->dropForeign(['historico_id']);
            $table->dropForeign(['historico_conta_debito_id']);
            $table->dropForeign(['historico_conta_credito_id']);
            $table->dropForeign(['conta_fluxo_id']);
            $table->dropForeign(['centro_de_custo_id']);
        });

        Schema::table('controladoria.operacao_padrao_empresa', function (Blueprint $table) {
            $table->dropColumn([
                'operacao_padrao_id',
                'empresa_id',
                'historico_id',
                'historico_conta_debito_id',
                'historico_conta_credito_id',
                'conta_fluxo_id',
                'centro_de_custo_id',
            ]);

            $table->unique(['operacao_padrao_uuid', 'empresa_uuid'], 'operacao_padrao_empresa_uuid_unique');
        });
    }

    public function down(): void
    {
        Schema::table('controladoria.operacao_padrao_empresa', function (Blueprint $table) {
            $table->unsignedBigInteger('operacao_padrao_id')->nullable()->after('operacao_padrao_uuid');
            $table->unsignedBigInteger('empresa_id')->nullable()->after('operacao_padrao_id');
            $table->unsignedBigInteger('historico_id')->nullable()->after('empresa_id');
            $table->unsignedBigInteger('historico_conta_debito_id')->nullable()->after('historico_id');
            $table->unsignedBigInteger('historico_conta_credito_id')->nullable()->after('historico_conta_debito_id');
            $table->unsignedBigInteger('conta_fluxo_id')->nullable()->after('historico_conta_credito_id');
            $table->unsignedBigInteger('centro_de_custo_id')->nullable()->after('conta_fluxo_id');

            $table->dropUnique('operacao_padrao_empresa_uuid_unique');
            $table->dropForeign(['operacao_padrao_uuid']);
            $table->dropForeign(['empresa_uuid']);
            $table->dropForeign(['historico_uuid']);
            $table->dropForeign(['historico_conta_debito_uuid']);
            $table->dropForeign(['historico_conta_credito_uuid']);
            $table->dropForeign(['conta_fluxo_uuid']);
            $table->dropForeign(['centro_de_custo_uuid']);
        });

        DB::statement('
            UPDATE controladoria.operacao_padrao_empresa AS ope
            SET operacao_padrao_id = op.id
            FROM controladoria.operacao_padrao AS op
            WHERE op.uuid = ope.operacao_padrao_uuid
        ');

        DB::statement('
            UPDATE controladoria.operacao_padrao_empresa AS ope
            SET empresa_id = emp.id
            FROM pessoa.empresa AS emp
            WHERE emp.uuid = ope.empresa_uuid
        ');

        DB::statement('
            UPDATE controladoria.operacao_padrao_empresa AS ope
            SET historico_id = h.id
            FROM controladoria.historico AS h
            WHERE h.uuid = ope.historico_uuid
        ');

        DB::statement('
            UPDATE controladoria.operacao_padrao_empresa AS ope
            SET historico_conta_debito_id = p.id
            FROM controladoria.plano_de_contas AS p
            WHERE p.uuid = ope.historico_conta_debito_uuid
        ');

        DB::statement('
            UPDATE controladoria.operacao_padrao_empresa AS ope
            SET historico_conta_credito_id = p.id
            FROM controladoria.plano_de_contas AS p
            WHERE p.uuid = ope.historico_conta_credito_uuid
        ');

        DB::statement('
            UPDATE controladoria.operacao_padrao_empresa AS ope
            SET conta_fluxo_id = p.id
            FROM controladoria.plano_de_contas AS p
            WHERE p.uuid = ope.conta_fluxo_uuid
        ');

        DB::statement('
            UPDATE controladoria.operacao_padrao_empresa AS ope
            SET centro_de_custo_id = cc.id
            FROM controladoria.centro_de_custo AS cc
            WHERE cc.uuid = ope.centro_de_custo_uuid
        ');

        Schema::table('controladoria.operacao_padrao_empresa', function (Blueprint $table) {
            $table->foreign('operacao_padrao_id')
                ->references('id')
                ->on('controladoria.operacao_padrao')
                ->cascadeOnDelete();
            $table->foreign('empresa_id')
                ->references('id')
                ->on('pessoa.empresa')
                ->cascadeOnDelete();
            $table->foreign('historico_id')
                ->references('id')
                ->on('controladoria.historico')
                ->cascadeOnDelete();
            $table->foreign('historico_conta_debito_id')
                ->references('id')
                ->on('controladoria.plano_de_contas')
                ->cascadeOnDelete();
            $table->foreign('historico_conta_credito_id')
                ->references('id')
                ->on('controladoria.plano_de_contas')
                ->cascadeOnDelete();
            $table->foreign('conta_fluxo_id')
                ->references('id')
                ->on('controladoria.plano_de_contas')
                ->nullOnDelete();
            $table->foreign('centro_de_custo_id')
                ->references('id')
                ->on('controladoria.centro_de_custo')
                ->nullOnDelete();

            $table->dropColumn([
                'operacao_padrao_uuid',
                'empresa_uuid',
                'historico_uuid',
                'historico_conta_debito_uuid',
                'historico_conta_credito_uuid',
                'conta_fluxo_uuid',
                'centro_de_custo_uuid',
            ]);

            $table->unique(['operacao_padrao_id', 'empresa_id'], 'operacao_padrao_empresa_unique');
        });
    }
};
