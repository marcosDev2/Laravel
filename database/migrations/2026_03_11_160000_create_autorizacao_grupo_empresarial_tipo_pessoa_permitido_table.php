<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('autorizacao.grupo_empresarial_tipo_pessoa_permitido')) {
            return;
        }

        Schema::create('autorizacao.grupo_empresarial_tipo_pessoa_permitido', function (Blueprint $table) {
            $table->uuid('uuid')->primary();
            $table->string('tipo', 50)->unique();
            $table->string('descricao', 255)->nullable();
            $table->string('coluna_validacao', 100)->unique();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        $now = now();

        DB::table('autorizacao.grupo_empresarial_tipo_pessoa_permitido')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'tipo' => 'transportadora',
                'descricao' => 'Permite vincular pessoas do tipo transportadora',
                'coluna_validacao' => 'transportadora',
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'tipo' => 'posto',
                'descricao' => 'Permite vincular pessoas do tipo posto',
                'coluna_validacao' => 'posto',
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'tipo' => 'empresa',
                'descricao' => 'Permite vincular pessoas do tipo empresa',
                'coluna_validacao' => 'empresa',
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('autorizacao.grupo_empresarial_tipo_pessoa_permitido');
    }
};
