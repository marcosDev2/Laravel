<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('crm.transportadora', function (Blueprint $table) {
            $table->boolean('tipo_validacao_link')->default(false)->after('enviar_protocolo');
            $table->boolean('tipo_validacao_telefone')->default(false)->after('tipo_validacao_link');
            $table->boolean('tipo_validacao_email')->default(false)->after('tipo_validacao_telefone');
            $table->string('validacao_link', 255)->nullable()->after('tipo_validacao_email');
            $table->string('validacao_telefone', 50)->nullable()->after('validacao_link');
            $table->string('validacao_email', 255)->nullable()->after('validacao_telefone');
        });

        Schema::table('crm.tms', function (Blueprint $table) {
            $table->dropColumn('link_validacao');
        });
    }

    public function down(): void
    {
        Schema::table('crm.transportadora', function (Blueprint $table) {
            $table->dropColumn([
                'tipo_validacao_link',
                'tipo_validacao_telefone',
                'tipo_validacao_email',
                'validacao_link',
                'validacao_telefone',
                'validacao_email',
            ]);
        });

        Schema::table('crm.tms', function (Blueprint $table) {
            $table->string('link_validacao', 255)->nullable()->after('nome');
        });
    }
};
