<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faturamento.tipo_documento_liberado', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('tipo_documento_uuid');
            $table->timestamps();

            $table->unique('tipo_documento_uuid', 'faturamento_tipo_documento_liberado_tipo_documento_unique');

            $table->foreign('tipo_documento_uuid')
                ->references('uuid')
                ->on('faturamento.tipo_documento')
                ->restrictOnDelete();
        });

        Schema::table('lancamento.lancamento_item', function (Blueprint $table) {
            $table->boolean('liberado')->default(false);
        });

        DB::statement(<<<'SQL'
            UPDATE lancamento.lancamento_item AS li
            SET liberado = EXISTS (
                SELECT 1
                FROM faturamento.tipo_documento_liberado AS tdl
                WHERE tdl.tipo_documento_uuid = li.tipo_documento_uuid
            )
        SQL);
    }

    public function down(): void
    {
        Schema::table('lancamento.lancamento_item', function (Blueprint $table) {
            $table->dropColumn('liberado');
        });

        Schema::dropIfExists('faturamento.tipo_documento_liberado');
    }
};
