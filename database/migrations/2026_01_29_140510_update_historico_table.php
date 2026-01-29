<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('controladoria.historico', function (Blueprint $table) {
            $table->uuid('conta_debito_uuid')->nullable()->after('conta_debito_id');
            $table->uuid('conta_credito_uuid')->nullable()->after('conta_credito_id');
        });

        DB::statement('
            UPDATE controladoria.historico AS h
            SET conta_debito_uuid = p.uuid
            FROM controladoria.plano_de_contas AS p
            WHERE p.id = h.conta_debito_id
        ');

        DB::statement('
            UPDATE controladoria.historico AS h
            SET conta_credito_uuid = p.uuid
            FROM controladoria.plano_de_contas AS p
            WHERE p.id = h.conta_credito_id
        ');

        Schema::table('controladoria.historico', function (Blueprint $table) {
            $table->foreign('conta_debito_uuid')
                ->references('uuid')
                ->on('controladoria.plano_de_contas')
                ->nullOnDelete();
            $table->foreign('conta_credito_uuid')
                ->references('uuid')
                ->on('controladoria.plano_de_contas')
                ->nullOnDelete();
        });

        Schema::table('controladoria.historico', function (Blueprint $table) {
            $table->dropColumn(['conta_debito_id', 'conta_credito_id']);
        });
    }

    public function down(): void
    {
        Schema::table('controladoria.historico', function (Blueprint $table) {
            $table->unsignedBigInteger('conta_debito_id')->nullable()->after('conta_debito_uuid');
            $table->unsignedBigInteger('conta_credito_id')->nullable()->after('conta_debito_id');

            $table->dropForeign(['conta_debito_uuid']);
            $table->dropForeign(['conta_credito_uuid']);
        });

        DB::statement('
            UPDATE controladoria.historico AS h
            SET conta_debito_id = p.id
            FROM controladoria.plano_de_contas AS p
            WHERE p.uuid = h.conta_debito_uuid
        ');

        DB::statement('
            UPDATE controladoria.historico AS h
            SET conta_credito_id = p.id
            FROM controladoria.plano_de_contas AS p
            WHERE p.uuid = h.conta_credito_uuid
        ');

        Schema::table('controladoria.historico', function (Blueprint $table) {
            $table->dropColumn(['conta_debito_uuid', 'conta_credito_uuid']);
        });
    }
};
