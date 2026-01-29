<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('controladoria.financeiro_fatura', function (Blueprint $table) {
            $table->uuid('empresa_uuid')->nullable()->after('empresa_id');
            $table->uuid('pessoa_uuid')->nullable()->after('pessoa_id');
            $table->uuid('historico_uuid')->nullable()->after('historico_id');
            $table->uuid('categoria_financeira_uuid')->nullable()->after('categoria_financeira_id');
            $table->uuid('centro_custo_uuid')->nullable()->after('centro_custo_id');
            $table->uuid('conta_fluxo_uuid')->nullable()->after('conta_fluxo_id');
        });

        DB::statement('
            UPDATE controladoria.financeiro_fatura AS ff
            SET empresa_uuid = emp.uuid
            FROM pessoa.empresa AS emp
            WHERE emp.id = ff.empresa_id
        ');

        DB::statement('
            UPDATE controladoria.financeiro_fatura AS ff
            SET pessoa_uuid = p.uuid
            FROM pessoa.pessoa AS p
            WHERE p.id = ff.pessoa_id
        ');

        DB::statement('
            UPDATE controladoria.financeiro_fatura AS ff
            SET historico_uuid = h.uuid
            FROM controladoria.historico AS h
            WHERE h.id = ff.historico_id
        ');

        DB::statement('
            UPDATE controladoria.financeiro_fatura AS ff
            SET categoria_financeira_uuid = cf.uuid::uuid
            FROM controladoria.financeiro_categoria AS cf
            WHERE cf.id = ff.categoria_financeira_id
        ');

        DB::statement("UPDATE controladoria.financeiro_categoria SET uuid = gen_random_uuid()::text WHERE uuid IS NULL OR uuid = ''");
        DB::statement('ALTER TABLE controladoria.financeiro_categoria ALTER COLUMN uuid TYPE uuid USING uuid::uuid');
        DB::statement('ALTER TABLE controladoria.financeiro_categoria ALTER COLUMN uuid SET NOT NULL');
        DB::statement('ALTER TABLE controladoria.financeiro_categoria ALTER COLUMN uuid SET DEFAULT gen_random_uuid()');

        DB::statement('
            UPDATE controladoria.financeiro_fatura AS ff
            SET centro_custo_uuid = cc.uuid
            FROM controladoria.centro_de_custo AS cc
            WHERE cc.id = ff.centro_custo_id
        ');

        DB::statement('
            UPDATE controladoria.financeiro_fatura AS ff
            SET conta_fluxo_uuid = pc.uuid
            FROM controladoria.plano_de_contas AS pc
            WHERE pc.id = ff.conta_fluxo_id
        ');

        DB::statement('ALTER TABLE controladoria.financeiro_fatura ALTER COLUMN empresa_uuid SET NOT NULL');
        DB::statement('ALTER TABLE controladoria.financeiro_fatura ALTER COLUMN pessoa_uuid SET NOT NULL');
        DB::statement('ALTER TABLE controladoria.financeiro_fatura ALTER COLUMN historico_uuid SET NOT NULL');
        DB::statement('ALTER TABLE controladoria.financeiro_fatura ALTER COLUMN categoria_financeira_uuid SET NOT NULL');
        DB::statement('ALTER TABLE controladoria.financeiro_fatura ALTER COLUMN centro_custo_uuid SET NOT NULL');

        Schema::table('controladoria.financeiro_fatura', function (Blueprint $table) {
            $table->foreign('empresa_uuid')
                ->references('uuid')
                ->on('pessoa.empresa')
                ->cascadeOnDelete();
            $table->foreign('pessoa_uuid')
                ->references('uuid')
                ->on('pessoa.pessoa')
                ->cascadeOnDelete();
            $table->foreign('historico_uuid')
                ->references('uuid')
                ->on('controladoria.historico')
                ->cascadeOnDelete();
            $table->foreign('categoria_financeira_uuid')
                ->references('uuid')
                ->on('controladoria.financeiro_categoria')
                ->cascadeOnDelete();
            $table->foreign('centro_custo_uuid')
                ->references('uuid')
                ->on('controladoria.centro_de_custo')
                ->cascadeOnDelete();
            $table->foreign('conta_fluxo_uuid')
                ->references('uuid')
                ->on('controladoria.plano_de_contas')
                ->cascadeOnDelete();
        });

        $legacyConstraints = [
            'controladoria_financeiro_fatura_empresa_id_foreign',
            'controladoria_financeiro_fatura_pessoa_id_foreign',
            'controladoria_financeiro_fatura_historico_id_foreign',
            'controladoria_financeiro_fatura_categoria_financeira_id_foreign',
            'controladoria_financeiro_fatura_centro_custo_id_foreign',
            'controladoria_financeiro_fatura_conta_fluxo_id_foreign',
        ];

        foreach ($legacyConstraints as $constraint) {
            DB::statement("ALTER TABLE controladoria.financeiro_fatura DROP CONSTRAINT IF EXISTS {$constraint}");
        }

        Schema::table('controladoria.financeiro_fatura', function (Blueprint $table) {
            $table->dropColumn([
                'empresa_id',
                'pessoa_id',
                'historico_id',
                'categoria_financeira_id',
                'centro_custo_id',
                'conta_fluxo_id',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('controladoria.financeiro_fatura', function (Blueprint $table) {
            $table->unsignedBigInteger('empresa_id')->nullable()->after('empresa_uuid');
            $table->unsignedBigInteger('pessoa_id')->nullable()->after('empresa_id');
            $table->unsignedBigInteger('historico_id')->nullable()->after('pessoa_id');
            $table->unsignedBigInteger('categoria_financeira_id')->nullable()->after('historico_id');
            $table->unsignedBigInteger('centro_custo_id')->nullable()->after('categoria_financeira_id');
            $table->unsignedBigInteger('conta_fluxo_id')->nullable()->after('centro_custo_id');

            $table->dropForeign(['empresa_uuid']);
            $table->dropForeign(['pessoa_uuid']);
            $table->dropForeign(['historico_uuid']);
            $table->dropForeign(['categoria_financeira_uuid']);
            $table->dropForeign(['centro_custo_uuid']);
            $table->dropForeign(['conta_fluxo_uuid']);
        });

        DB::statement('
            UPDATE controladoria.financeiro_fatura AS ff
            SET empresa_id = emp.id
            FROM pessoa.empresa AS emp
            WHERE emp.uuid = ff.empresa_uuid
        ');

        DB::statement('
            UPDATE controladoria.financeiro_fatura AS ff
            SET pessoa_id = p.id
            FROM pessoa.pessoa AS p
            WHERE p.uuid = ff.pessoa_uuid
        ');

        DB::statement('
            UPDATE controladoria.financeiro_fatura AS ff
            SET historico_id = h.id
            FROM controladoria.historico AS h
            WHERE h.uuid = ff.historico_uuid
        ');

        DB::statement('
            UPDATE controladoria.financeiro_fatura AS ff
            SET categoria_financeira_id = cf.id
            FROM controladoria.financeiro_categoria AS cf
            WHERE cf.uuid = ff.categoria_financeira_uuid
        ');

        DB::statement('
            UPDATE controladoria.financeiro_fatura AS ff
            SET centro_custo_id = cc.id
            FROM controladoria.centro_de_custo AS cc
            WHERE cc.uuid = ff.centro_custo_uuid
        ');

        DB::statement('
            UPDATE controladoria.financeiro_fatura AS ff
            SET conta_fluxo_id = pc.id
            FROM controladoria.plano_de_contas AS pc
            WHERE pc.uuid = ff.conta_fluxo_uuid
        ');

        Schema::table('controladoria.financeiro_fatura', function (Blueprint $table) {
            $table->foreign('empresa_id')
                ->references('id')
                ->on('pessoa.empresa')
                ->cascadeOnDelete();
            $table->foreign('pessoa_id')
                ->references('id')
                ->on('pessoa.pessoa')
                ->cascadeOnDelete();
            $table->foreign('historico_id')
                ->references('id')
                ->on('controladoria.historico')
                ->cascadeOnDelete();
            $table->foreign('categoria_financeira_id')
                ->references('id')
                ->on('controladoria.financeiro_categoria')
                ->cascadeOnDelete();
            $table->foreign('centro_custo_id')
                ->references('id')
                ->on('controladoria.centro_de_custo')
                ->cascadeOnDelete();
            $table->foreign('conta_fluxo_id')
                ->references('id')
                ->on('controladoria.plano_de_contas')
                ->cascadeOnDelete();

            $table->dropColumn([
                'empresa_uuid',
                'pessoa_uuid',
                'historico_uuid',
                'categoria_financeira_uuid',
                'centro_custo_uuid',
                'conta_fluxo_uuid',
            ]);
        });

        DB::statement('ALTER TABLE controladoria.financeiro_categoria ALTER COLUMN uuid DROP DEFAULT');
        DB::statement('ALTER TABLE controladoria.financeiro_categoria ALTER COLUMN uuid DROP NOT NULL');
        DB::statement('ALTER TABLE controladoria.financeiro_categoria ALTER COLUMN uuid TYPE varchar(255) USING uuid::text');
    }
};
