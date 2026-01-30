<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('controladoria.empresa_plano_de_contas', function (Blueprint $table) {
            $table->uuid('uuid')->default(DB::raw('gen_random_uuid()'))->unique()->after('id');
            $table->uuid('empresa_uuid')->nullable()->after('empresa_id');
            $table->uuid('plano_de_contas_uuid')->nullable()->after('plano_de_contas_id');
        });

        DB::statement('
            UPDATE controladoria.empresa_plano_de_contas AS ep
            SET empresa_uuid = e.uuid
            FROM pessoa.empresa AS e
            WHERE e.id = ep.empresa_id
        ');

        DB::statement('
            UPDATE controladoria.empresa_plano_de_contas AS ep
            SET plano_de_contas_uuid = p.uuid
            FROM controladoria.plano_de_contas AS p
            WHERE p.id = ep.plano_de_contas_id
        ');

        DB::statement('ALTER TABLE controladoria.empresa_plano_de_contas ALTER COLUMN empresa_uuid SET NOT NULL');
        DB::statement('ALTER TABLE controladoria.empresa_plano_de_contas ALTER COLUMN plano_de_contas_uuid SET NOT NULL');

        Schema::table('controladoria.empresa_plano_de_contas', function (Blueprint $table) {
            $table->unique(['empresa_uuid', 'plano_de_contas_uuid'], 'empresa_plano_uuid_unique');
            $table->foreign('empresa_uuid')
                ->references('uuid')
                ->on('pessoa.empresa')
                ->cascadeOnDelete();
            $table->foreign('plano_de_contas_uuid')
                ->references('uuid')
                ->on('controladoria.plano_de_contas')
                ->cascadeOnDelete();
        });

        Schema::table('controladoria.empresa_plano_de_contas', function (Blueprint $table) {
            $table->dropForeign(['empresa_id']);
            $table->dropForeign(['plano_de_contas_id']);
            $table->dropUnique('empresa_plano_unique');
            $table->dropColumn(['empresa_id', 'plano_de_contas_id']);
        });
    }

    public function down(): void
    {
        Schema::table('controladoria.empresa_plano_de_contas', function (Blueprint $table) {
            $table->unsignedBigInteger('empresa_id')->nullable()->after('uuid');
            $table->unsignedBigInteger('plano_de_contas_id')->nullable()->after('empresa_id');

            $table->dropForeign(['empresa_uuid']);
            $table->dropForeign(['plano_de_contas_uuid']);
            $table->dropUnique('empresa_plano_uuid_unique');
        });

        DB::statement('
            UPDATE controladoria.empresa_plano_de_contas AS ep
            SET empresa_id = e.id
            FROM pessoa.empresa AS e
            WHERE e.uuid = ep.empresa_uuid
        ');

        DB::statement('
            UPDATE controladoria.empresa_plano_de_contas AS ep
            SET plano_de_contas_id = p.id
            FROM controladoria.plano_de_contas AS p
            WHERE p.uuid = ep.plano_de_contas_uuid
        ');

        DB::statement('ALTER TABLE controladoria.empresa_plano_de_contas ALTER COLUMN empresa_id SET NOT NULL');
        DB::statement('ALTER TABLE controladoria.empresa_plano_de_contas ALTER COLUMN plano_de_contas_id SET NOT NULL');

        Schema::table('controladoria.empresa_plano_de_contas', function (Blueprint $table) {
            $table->unique(['empresa_id', 'plano_de_contas_id'], 'empresa_plano_unique');
            $table->foreign('empresa_id')
                ->references('id')
                ->on('pessoa.empresa')
                ->cascadeOnDelete();
            $table->foreign('plano_de_contas_id')
                ->references('id')
                ->on('controladoria.plano_de_contas')
                ->cascadeOnDelete();

            $table->dropUnique('empresa_plano_uuid_unique');
            $table->dropUnique('empresa_plano_de_contas_uuid_unique');
            $table->dropColumn(['uuid', 'empresa_uuid', 'plano_de_contas_uuid']);
        });
    }
};
