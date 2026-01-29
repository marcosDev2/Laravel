<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('controladoria.saldo_inicial_conta', function (Blueprint $table) {
            $table->uuid('uuid')->default(DB::raw('gen_random_uuid()'))->unique()->after('id');
            $table->uuid('empresa_uuid')->nullable()->after('empresa_plano_de_contas_id');
            $table->uuid('empresa_plano_de_contas_uuid')->nullable()->after('empresa_uuid');
        });

        DB::statement('
            UPDATE controladoria.saldo_inicial_conta AS sic
            SET empresa_plano_de_contas_uuid = ep.uuid,
                empresa_uuid = e.uuid
            FROM controladoria.empresa_plano_de_contas AS ep
            INNER JOIN pessoa.empresa AS e ON e.uuid = ep.empresa_uuid
            WHERE ep.id = sic.empresa_plano_de_contas_id
        ');

        DB::statement('ALTER TABLE controladoria.saldo_inicial_conta ALTER COLUMN empresa_uuid SET NOT NULL');
        DB::statement('ALTER TABLE controladoria.saldo_inicial_conta ALTER COLUMN empresa_plano_de_contas_uuid SET NOT NULL');

        Schema::table('controladoria.saldo_inicial_conta', function (Blueprint $table) {
            $table->dropUnique('saldo_inicial_unique');
            $table->unique(['empresa_plano_de_contas_uuid', 'data_referencia'], 'saldo_inicial_uuid_unique');
            $table->foreign('empresa_uuid')
                ->references('uuid')
                ->on('pessoa.empresa')
                ->cascadeOnDelete();
            $table->foreign('empresa_plano_de_contas_uuid')
                ->references('uuid')
                ->on('controladoria.empresa_plano_de_contas')
                ->cascadeOnDelete();
        });

        Schema::table('controladoria.saldo_inicial_conta', function (Blueprint $table) {
            $table->dropForeign(['empresa_plano_de_contas_id']);
            $table->dropColumn('empresa_plano_de_contas_id');
        });
    }

    public function down(): void
    {
        Schema::table('controladoria.saldo_inicial_conta', function (Blueprint $table) {
            $table->unsignedBigInteger('empresa_plano_de_contas_id')->nullable()->after('uuid');

            $table->dropForeign(['empresa_uuid']);
            $table->dropForeign(['empresa_plano_de_contas_uuid']);
            $table->dropUnique('saldo_inicial_uuid_unique');
        });

        DB::statement('
            UPDATE controladoria.saldo_inicial_conta AS sic
            SET empresa_plano_de_contas_id = ep.id
            FROM controladoria.empresa_plano_de_contas AS ep
            WHERE ep.uuid = sic.empresa_plano_de_contas_uuid
        ');

        DB::statement('ALTER TABLE controladoria.saldo_inicial_conta ALTER COLUMN empresa_plano_de_contas_id SET NOT NULL');

        Schema::table('controladoria.saldo_inicial_conta', function (Blueprint $table) {
            $table->unique(['empresa_plano_de_contas_id', 'data_referencia'], 'saldo_inicial_unique');
            $table->foreign('empresa_plano_de_contas_id')
                ->references('id')
                ->on('controladoria.empresa_plano_de_contas')
                ->cascadeOnDelete();

            $table->dropUnique('controladoria_saldo_inicial_conta_uuid_unique');
            $table->dropColumn(['uuid', 'empresa_uuid', 'empresa_plano_de_contas_uuid']);
        });
    }
};
