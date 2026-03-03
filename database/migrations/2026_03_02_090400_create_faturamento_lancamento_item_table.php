<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('faturamento.lancamento_item', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->string('numero_doc', 120);
            $table->uuid('produto_uuid');
            $table->uuid('lancamento_uuid');
            $table->timestamps();

            $table->foreign('lancamento_uuid')
                ->references('uuid')
                ->on('faturamento.lancamento')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('faturamento.lancamento_item');
    }
};
