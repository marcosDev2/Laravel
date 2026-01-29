<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('controladoria.empresa_historico', function (Blueprint $table) {
            $table->uuid('uuid')->default(DB::raw('gen_random_uuid()'))->unique('empresa_historico_uuid_key')->after('id');
            $table->uuid('empresa_uuid')->nullable()->after('empresa_id');
            $table->uuid('historico_uuid')->nullable()->after('historico_id');
        });

        DB::statement('
            UPDATE controladoria.empresa_historico AS eh
            SET empresa_uuid = emp.uuid
            FROM pessoa.empresa AS emp
            WHERE emp.id = eh.empresa_id
        ');

        DB::statement('
            UPDATE controladoria.empresa_historico AS eh
            SET historico_uuid = h.uuid
            FROM controladoria.historico AS h
            WHERE h.id = eh.historico_id
        ');

        DB::statement('ALTER TABLE controladoria.empresa_historico ALTER COLUMN empresa_uuid SET NOT NULL');
        DB::statement('ALTER TABLE controladoria.empresa_historico ALTER COLUMN historico_uuid SET NOT NULL');

        Schema::table('controladoria.empresa_historico', function (Blueprint $table) {
            $table->unique(['empresa_uuid', 'historico_uuid'], 'empresa_historico_uuid_unique');
            $table->foreign('empresa_uuid')
                ->references('uuid')
                ->on('pessoa.empresa')
                ->cascadeOnDelete();
            $table->foreign('historico_uuid')
                ->references('uuid')
                ->on('controladoria.historico')
                ->cascadeOnDelete();
        });

        Schema::table('controladoria.empresa_historico', function (Blueprint $table) {
            $table->dropUnique('empresa_historico_emp_hist_unique');
            $table->dropIndex(['empresa_id']);
            $table->dropIndex(['historico_id']);
            $table->dropColumn(['empresa_id', 'historico_id']);
        });
    }

    public function down(): void
    {
        Schema::table('controladoria.empresa_historico', function (Blueprint $table) {
            $table->unsignedBigInteger('empresa_id')->nullable()->after('uuid');
            $table->unsignedBigInteger('historico_id')->nullable()->after('empresa_id');

            $table->dropUnique('empresa_historico_uuid_unique');
            $table->dropForeign(['empresa_uuid']);
            $table->dropForeign(['historico_uuid']);
        });

        DB::statement('
            UPDATE controladoria.empresa_historico AS eh
            SET empresa_id = emp.id
            FROM pessoa.empresa AS emp
            WHERE emp.uuid = eh.empresa_uuid
        ');

        DB::statement('
            UPDATE controladoria.empresa_historico AS eh
            SET historico_id = h.id
            FROM controladoria.historico AS h
            WHERE h.uuid = eh.historico_uuid
        ');

        DB::statement('ALTER TABLE controladoria.empresa_historico ALTER COLUMN empresa_id SET NOT NULL');
        DB::statement('ALTER TABLE controladoria.empresa_historico ALTER COLUMN historico_id SET NOT NULL');

        Schema::table('controladoria.empresa_historico', function (Blueprint $table) {
            $table->unique(['empresa_id', 'historico_id'], 'empresa_historico_emp_hist_unique');
            $table->index('empresa_id');
            $table->index('historico_id');

            $table->dropUnique('empresa_historico_uuid_key');
            $table->dropColumn(['uuid', 'empresa_uuid', 'historico_uuid']);
        });
    }
};
