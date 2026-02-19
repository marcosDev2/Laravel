<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parametros_globais', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->decimal('taxa_juros', 12, 4)->default(0);
            $table->decimal('taxa_multa', 12, 4)->default(0);
            $table->char('tipo_juros', 1);
            $table->timestamps();
            $table->softDeletes();
        });

        DB::statement("ALTER TABLE parametros_globais ADD CONSTRAINT parametros_globais_tipo_juros_check CHECK (tipo_juros IN ('S', 'C'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('parametros_globais');
    }
};
