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
        Schema::dropIfExists('pessoa.empresa');

        Schema::create('pessoa.empresa', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('pessoa_id')->unsigned()->unique();
            $table->uuid('uuid')->unique();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->softDeletes();
            // $table->foreign('pessoa_id')->references('id')->on('pessoa.pessoa');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pessoa.empresa');
    }
};
