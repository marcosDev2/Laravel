<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lancamento.lancamento_detalhado_ciot', function (Blueprint $table) {
            $table->string('protocolo_antt', 60)->nullable()->after('inteiro_base');
        });
    }

    public function down(): void
    {
        Schema::table('lancamento.lancamento_detalhado_ciot', function (Blueprint $table) {
            $table->dropColumn('protocolo_antt');
        });
    }
};
