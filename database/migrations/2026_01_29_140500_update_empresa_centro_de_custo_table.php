<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('controladoria.empresa_centro_de_custo', function (Blueprint $table) {
            $table->uuid('uuid')->default(DB::raw('gen_random_uuid()'))->unique('empresa_centro_de_custo_uuid_key')->after('id');
            $table->uuid('empresa_uuid')->nullable()->after('empresa_id');
            $table->uuid('centro_de_custo_uuid')->nullable()->after('centro_de_custo_id');
        });

        DB::statement('
            UPDATE controladoria.empresa_centro_de_custo AS ecc
            SET empresa_uuid = emp.uuid
            FROM pessoa.empresa AS emp
            WHERE emp.id = ecc.empresa_id
        ');

        DB::statement('
            UPDATE controladoria.empresa_centro_de_custo AS ecc
            SET centro_de_custo_uuid = cc.uuid::uuid
            FROM controladoria.centro_de_custo AS cc
            WHERE cc.id = ecc.centro_de_custo_id
        ');

        DB::statement('ALTER TABLE controladoria.empresa_centro_de_custo ALTER COLUMN empresa_uuid SET NOT NULL');
        DB::statement('ALTER TABLE controladoria.empresa_centro_de_custo ALTER COLUMN centro_de_custo_uuid SET NOT NULL');

        Schema::table('controladoria.empresa_centro_de_custo', function (Blueprint $table) {
            $table->unique(['empresa_uuid', 'centro_de_custo_uuid'], 'empresa_centro_de_custo_uuid_unique');
            $table->foreign('empresa_uuid')
                ->references('uuid')
                ->on('pessoa.empresa')
                ->cascadeOnDelete();
            $table->foreign('centro_de_custo_uuid')
                ->references('uuid')
                ->on('controladoria.centro_de_custo')
                ->cascadeOnDelete();

            $table->dropForeign(['empresa_id']);
            $table->dropForeign(['centro_de_custo_id']);
        });

        Schema::table('controladoria.empresa_centro_de_custo', function (Blueprint $table) {
            $table->dropColumn(['empresa_id', 'centro_de_custo_id']);
        });
    }

    public function down(): void
    {
        Schema::table('controladoria.empresa_centro_de_custo', function (Blueprint $table) {
            $table->unsignedBigInteger('empresa_id')->nullable()->after('uuid');
            $table->unsignedBigInteger('centro_de_custo_id')->nullable()->after('empresa_id');

            $table->dropUnique('empresa_centro_de_custo_uuid_unique');
            $table->dropForeign(['empresa_uuid']);
            $table->dropForeign(['centro_de_custo_uuid']);
        });

        DB::statement('
            UPDATE controladoria.empresa_centro_de_custo AS ecc
            SET empresa_id = emp.id
            FROM pessoa.empresa AS emp
            WHERE emp.uuid = ecc.empresa_uuid
        ');

        DB::statement('
            UPDATE controladoria.empresa_centro_de_custo AS ecc
            SET centro_de_custo_id = cc.id
            FROM controladoria.centro_de_custo AS cc
            WHERE cc.uuid = ecc.centro_de_custo_uuid
        ');

        DB::statement('ALTER TABLE controladoria.empresa_centro_de_custo ALTER COLUMN empresa_id SET NOT NULL');
        DB::statement('ALTER TABLE controladoria.empresa_centro_de_custo ALTER COLUMN centro_de_custo_id SET NOT NULL');

        Schema::table('controladoria.empresa_centro_de_custo', function (Blueprint $table) {
            $table->foreign('empresa_id')
                ->references('id')
                ->on('pessoa.empresa')
                ->cascadeOnDelete();
            $table->foreign('centro_de_custo_id')
                ->references('id')
                ->on('controladoria.centro_de_custo')
                ->cascadeOnDelete();

            $table->dropUnique('empresa_centro_de_custo_uuid_key');
            $table->dropColumn(['uuid', 'empresa_uuid', 'centro_de_custo_uuid']);
        });
    }
};
