<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auth.terms_of_use', function (Blueprint $table) {
            $table->uuid('uuid')->primary();
            $table->string('titulo');
            $table->string('versao', 50);
            $table->longText('conteudo');
            $table->boolean('ativo')->default(true)->index();
            $table->timestamp('vigente_em')->nullable()->index();
            $table->uuid('created_by_uuid')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('auth.terms_of_use_acceptances', function (Blueprint $table) {
            $table->uuid('uuid')->primary();
            $table->uuid('term_uuid')->index();
            $table->uuid('user_uuid')->index();
            $table->timestamp('aceito_em')->nullable();
            $table->string('origem', 30)->default('app');
            $table->timestamps();

            $table->unique(['term_uuid', 'user_uuid']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auth.terms_of_use_acceptances');
        Schema::dropIfExists('auth.terms_of_use');
    }
};
