<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pessoa.juridica', function (Blueprint $table) {
            $table->foreignId('pessoa_id')->primary()->constrained('pessoa.pessoa')->cascadeOnDelete();
            $table->uuid('uuid')->unique();
            $table->string('nome_fantasia', 200)->nullable();
            $table->string('ie', 20)->nullable();
            $table->string('im', 20)->nullable();
            $table->string('enquadramento_fiscal', 50)->nullable();
            $table->date('data_fundacao')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pessoa.juridica');
    }
};
