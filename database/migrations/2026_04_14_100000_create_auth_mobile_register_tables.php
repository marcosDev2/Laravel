<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auth.mobile_register_profiles', function (Blueprint $table) {
            $table->uuid('uuid')->primary();
            $table->uuid('user_uuid')->unique()->index();
            $table->uuid('pessoa_uuid')->unique()->index();
            $table->enum('tipo_pessoa', ['PF', 'PJ']);
            $table->enum('status', ['P', 'A', 'R', 'I'])->default('P')->index();
            $table->string('motivo_reprovacao')->nullable();
            $table->text('observacao_analise')->nullable();
            $table->timestamps();
        });

        Schema::create('auth.mobile_register_tokens', function (Blueprint $table) {
            $table->uuid('uuid')->primary();
            $table->enum('tipo_pessoa', ['PF', 'PJ']);
            $table->string('documento', 20)->index();
            $table->string('email')->nullable();
            $table->string('celular', 20)->nullable();
            $table->string('token', 6);
            $table->timestamps();

            $table->index(['documento', 'created_at']);
        });

        Schema::create('auth.mobile_document_requirements', function (Blueprint $table) {
            $table->uuid('uuid')->primary();
            $table->string('chave')->unique();
            $table->string('nome');
            $table->text('descricao')->nullable();
            $table->enum('tipo_pessoa', ['PF', 'PJ', 'AMBOS'])->default('AMBOS')->index();
            $table->boolean('obrigatorio')->default(true);
            $table->boolean('ativo')->default(true)->index();
            $table->unsignedInteger('ordem')->default(0);
            $table->timestamps();
        });

        Schema::create('auth.mobile_register_documents', function (Blueprint $table) {
            $table->uuid('uuid')->primary();
            $table->uuid('profile_uuid')->index();
            $table->uuid('requirement_uuid')->nullable()->index();
            $table->string('chave');
            $table->string('nome');
            $table->string('original_name');
            $table->string('stored_name');
            $table->string('disk', 50);
            $table->string('path');
            $table->string('mime', 120)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->uuid('uploaded_by_uuid')->nullable()->index();
            $table->string('uploaded_by_role', 20)->default('user');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('auth.mobile_register_submissions', function (Blueprint $table) {
            $table->uuid('uuid')->primary();
            $table->uuid('profile_uuid')->index();
            $table->enum('status_avaliado', ['P', 'A', 'R', 'I'])->index();
            $table->string('motivo_reprovacao')->nullable();
            $table->text('observacao')->nullable();
            $table->uuid('actor_user_uuid')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auth.mobile_register_submissions');
        Schema::dropIfExists('auth.mobile_register_documents');
        Schema::dropIfExists('auth.mobile_document_requirements');
        Schema::dropIfExists('auth.mobile_register_tokens');
        Schema::dropIfExists('auth.mobile_register_profiles');
    }
};
